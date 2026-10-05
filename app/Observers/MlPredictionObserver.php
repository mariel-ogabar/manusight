<?php

namespace App\Observers;

use App\Enums\AuditEvent;
use App\Models\Manuscript;
use App\Models\MlEstimateHistory;
use App\Models\MlPrediction;
use App\Models\StageSchedule;
use App\Services\AuditLogger;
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
            $this->handle($prediction, null);
        }
    }

    public function updated(MlPrediction $prediction): void
    {
        if ($prediction->wasChanged('predicted_days') && $prediction->predicted_days !== null) {
            $this->handle($prediction, $prediction->getOriginal('predicted_days'));
        }
    }

    /** $previousDays is null for a first estimate (created) and the old value for a recalculation (updated). */
    private function handle(MlPrediction $prediction, mixed $previousDays): void
    {
        try {
            MlEstimateHistory::create([
                'manuscript_id'  => $prediction->manuscript_id,
                'stage'          => $prediction->stage,
                'model_version'  => $prediction->model_version,
                'estimated_days' => $prediction->predicted_days,
                'recorded_at'    => $prediction->predicted_at ?? now(),
            ]);

            $this->auditEstimate($prediction, $previousDays);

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

    /** An audit problem must never stop the schedule sync below, so it gets its own guard. */
    private function auditEstimate(MlPrediction $prediction, mixed $previousDays): void
    {
        try {
            app(AuditLogger::class)->record(
                $prediction->manuscript_id,
                $prediction->stage,
                $previousDays === null ? AuditEvent::ML_ESTIMATE_CREATED : AuditEvent::ML_ESTIMATE_UPDATED,
                $previousDays === null ? null : ['estimated_days' => $previousDays],
                ['estimated_days' => $prediction->predicted_days, 'model_version' => $prediction->model_version],
            );
        } catch (Throwable $e) {
            Log::warning('ML estimate audit failed.', ['ml_prediction_id' => $prediction->id, 'error' => $e->getMessage()]);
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

        // The EIC alert (TIMELINE RISK / UPDATED ML ESTIMATE) is raised by the alert engine
        // when handle() re-evaluates this manuscript, so there is exactly one notification.
    }
}
