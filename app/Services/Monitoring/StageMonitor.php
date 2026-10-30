<?php

namespace App\Services\Monitoring;

use App\Models\Manuscript;
use App\Models\StageSchedule;
use App\Services\Alerts\AlertEngine;
use App\Services\DelayDetector;
use Carbon\CarbonInterface;
use Throwable;

/**
 * Runs the evaluator and caches each stage's status on stage_schedules
 * (status, status_changed_at). The cache is written with a base-query
 * update so updated_at and every schedule/ML column stay untouched:
 * monitoring never changes a date.
 */
class StageMonitor
{
    public function __construct(
        private StageStatusEvaluator $evaluator,
        private DelayDetector $detector,
        private AlertEngine $engine,
    ) {
    }

    /** Re-evaluate one manuscript now (used by event hooks) and cache the statuses. */
    public function refresh(Manuscript $manuscript, ?CarbonInterface $now = null, bool $syncAlerts = true): array
    {
        $manuscript->unsetRelation('stageSchedules');
        $manuscript->load('stageSchedules');

        $evaluations = $this->evaluator->evaluateAll($manuscript, $now);

        foreach ($manuscript->stageSchedules as $row) {
            $evaluation = $evaluations[$row->stage] ?? null;
            if ($evaluation) {
                $this->persist($row, $evaluation);
            }
        }

        // Turn the findings into alerts straight away (hooks), not on the next hourly run.
        if ($syncAlerts) {
            $this->engine->sync($manuscript, $evaluations);
        }

        return $evaluations;
    }

    /** Never throws: an event hook must not break the workflow action that triggered it. */
    public function refreshSafely(Manuscript $manuscript): void
    {
        try {
            $this->refresh($manuscript);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Hourly entry point: cache every status, then run the delay detector
     * (overdue / at risk / late start / running long alerts).
     *
     * @return array{checked:int, status_changes:int, created:int, resolved:int}
     */
    public function run(?CarbonInterface $now = null): array
    {
        $checked = 0;
        $changes = 0;

        Manuscript::notWithdrawn()
            ->whereHas('stageSchedules')
            ->with(['stageSchedules', 'feedbacks'])
            ->chunkById(100, function ($manuscripts) use ($now, &$checked, &$changes) {
                foreach ($manuscripts as $manuscript) {
                    $before = $manuscript->stageSchedules->pluck('status', 'stage')->all();
                    $this->refresh($manuscript, $now, false);
                    $after = $manuscript->stageSchedules->pluck('status', 'stage')->all();
                    $changes += count(array_diff_assoc($after, $before));
                    $checked++;
                }
            });

        // Alerts are synced in one capped pass (TIMELINE_MAX_NOTIFICATIONS_PER_RUN): it first sends
        // what an earlier run held back, then raises, escalates and resolves.
        $alerts = $this->engine->run($now);

        return [
            'checked'        => $checked,
            'status_changes' => $changes,
            'created'        => $alerts['created'],
            'resolved'       => $alerts['resolved'],
            'escalated'      => $alerts['escalated'],
            'notified'       => $alerts['notified'],
        ];
    }

    private function persist(StageSchedule $row, StageEvaluation $evaluation): void
    {
        $new = $evaluation->status->value;

        if ($row->status === $new) {
            return;
        }

        StageSchedule::whereKey($row->id)->toBase()->update([
            'status'            => $new,
            'status_changed_at' => now(),
        ]);

        $row->status = $new;
        $row->syncOriginal();
    }
}
