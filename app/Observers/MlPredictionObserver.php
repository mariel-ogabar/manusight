<?php

namespace App\Observers;

use App\Models\Manuscript;
use App\Models\MlEstimateHistory;
use App\Models\MlPrediction;
use App\Models\StageSchedule;
use App\Models\User;
use App\Notifications\ManuscriptNotification;
use App\Services\Monitoring\StageMonitor;
use App\Services\TimelineScheduler;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Keeps the ML ESTIMATE side of the timeline in step with ml_predictions.
 *
 * ml_predictions keeps one row per (manuscript, stage) and overwrites
 * predicted_days on recalculation, so this observer records every new value
 * in ml_estimate_history. For a RECALCULATION it also copies the new value
 * into stage_schedules.ml_estimated_duration and flags the row so the EIC
 * can choose Apply or Keep.
 *
 * It NEVER changes scheduled_duration or any scheduled date, and it never
 * writes back to ml_predictions. A failure here is logged and swallowed so
 * it can never break the ML update that triggered it.
 */
class MlPredictionObserver
{
    public function created(MlPrediction $prediction): void
    {
        if ($prediction->predicted_days !== null) {
            $this->handle($prediction);
        }
    }

    public function updated(MlPrediction $prediction): void
    {
        if ($prediction->wasChanged('predicted_days') && $prediction->predicted_days !== null) {
            $this->handle($prediction);
        }
    }

    private function handle(MlPrediction $prediction): void
    {
        try {
            MlEstimateHistory::create([
                'manuscript_id'  => $prediction->manuscript_id,
                'stage'          => $prediction->stage,
                'model_version'  => $prediction->model_version,
                'estimated_days' => $prediction->predicted_days,
                'recorded_at'    => $prediction->predicted_at ?? now(),
            ]);

            if ($this->isRecalculation($prediction)) {
                $this->syncSchedule($prediction);

                // Evaluate right away (ML risk / updated estimate) instead of waiting for the next monitor run.
                if ($manuscript = Manuscript::find($prediction->manuscript_id)) {
                    app(StageMonitor::class)->refreshSafely($manuscript);
                }
            }
        } catch (Throwable $e) {
            Log::warning('MlPredictionObserver failed.', [
                'ml_prediction_id' => $prediction->id,
                'error'            => $e->getMessage(),
            ]);
        }
    }

    /**
     * The ML service returns whatever version string is loaded (it does not
     * always contain "recalc"), so the version name alone is not reliable.
     * Every MlPredictionService::predict*Recalc method also writes
     * input_features['current_prediction_inputs']; early predictions never do.
     */
    private function isRecalculation(MlPrediction $prediction): bool
    {
        return str_contains((string) $prediction->model_version, 'recalc')
            || array_key_exists('current_prediction_inputs', $prediction->input_features ?? []);
    }

    private function syncSchedule(MlPrediction $prediction): void
    {
        $row = StageSchedule::where('manuscript_id', $prediction->manuscript_id)
            ->where('stage', $prediction->stage)
            ->first();

        // No schedule yet (not initialised / not backfilled), or the stage is
        // already finished: an estimate for it is moot, leave the row alone.
        if (! $row || $row->isCompleted()) {
            return;
        }

        $newMl   = $prediction->predicted_days;
        $differs = ! $row->is_skipped
            && TimelineScheduler::roundDays($newMl) !== $row->scheduled_duration;

        $row->update([
            'previous_ml_estimated_duration' => $row->ml_estimated_duration,
            'ml_estimated_duration'          => $newMl,
            'ml_update_pending'              => $differs,
        ]);

        if ($differs) {
            $this->notifyEic($prediction, $row);
        }
    }

    private function notifyEic(MlPrediction $prediction, StageSchedule $row): void
    {
        $manuscript = Manuscript::with('journal')->find($prediction->manuscript_id);

        if (! $manuscript) {
            return;
        }

        $eic = $manuscript->journal?->eic
            ?? ($manuscript->journal?->eic_id ? User::find($manuscript->journal->eic_id) : null);

        if (! $eic) {
            return;
        }

        $label = ucwords(str_replace('_', ' ', $row->stage));

        $eic->notify(new ManuscriptNotification(
            "Updated ML estimate for {$label} on manuscript {$manuscript->reference_no}: "
                . TimelineScheduler::roundDays($row->ml_estimated_duration)
                . " days (scheduled: {$row->scheduled_duration} days). "
                . 'Open the timeline to apply it or keep the current schedule.',
            route('eic.manuscripts.stage', [$manuscript, $manuscript->stage])
        ));
    }
}
