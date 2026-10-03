<?php

namespace App\Services;

use App\Enums\AlertType;
use App\Models\EditorialFeedback;
use App\Models\Manuscript;
use App\Models\ScheduleAlert;
use App\Models\StageSchedule;
use App\Notifications\ManuscriptNotification;
use App\Services\Monitoring\StageStatusEvaluator;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Phase 5: flags stages that are late or likely to be. It only reads the
 * schedule and writes schedule_alerts; an alert NEVER changes a date.
 *
 *   overdue       today is past scheduled_end_date and the stage is not complete
 *   at_risk       under 20% of the scheduled duration remains (not yet overdue)
 *   late_start    the previous stage ended more than 2 days ago and this one has not started
 *   running_long  days since actual_start_date exceed ml_estimated_duration x 1.25
 *
 * One unresolved alert per (manuscript, stage, type): a repeat run neither
 * duplicates it nor re-notifies. An alert resolves itself when its condition
 * clears or the stage completes.
 */
class DelayDetector
{
    public function __construct(private ?StageStatusEvaluator $evaluator = null)
    {
        $this->evaluator ??= new StageStatusEvaluator();
    }

    // Fallback defaults only; the live thresholds come from config/timeline.php.
    public const LATE_START_GRACE_DAYS = 2;
    public const AT_RISK_FRACTION      = 0.2;
    public const RUNNING_LONG_FACTOR   = 1.25;

    /** @return array{checked:int, created:int, resolved:int} */
    public function run(?CarbonInterface $now = null): array
    {
        $today  = CarbonImmutable::instance($now ?? now())->startOfDay();
        $totals = ['checked' => 0, 'created' => 0, 'resolved' => 0];

        Manuscript::whereHas('stageSchedules')
            ->with(['stageSchedules', 'journal.eic'])
            ->chunkById(100, function ($manuscripts) use ($today, &$totals) {
                foreach ($manuscripts as $manuscript) {
                    $result = $this->sync($manuscript, $this->conditions($manuscript, $today));
                    $totals['checked']++;
                    $totals['created']  += $result['created'];
                    $totals['resolved'] += $result['resolved'];
                }
            });

        return $totals;
    }

    /**
     * The alerts that should exist right now: [stage => [type => message]].
     * Empty for a manuscript that is rejected or has nothing left to run.
     *
     * Phase 3: the rules live in StageStatusEvaluator. This keeps only the
     * four original alert types (the engine's other findings become alerts
     * in the alert engine), so existing alerts and notifications are unchanged.
     */
    public function conditions(Manuscript $manuscript, CarbonImmutable $today): array
    {
        if ($this->isRejected($manuscript)) {
            return [];
        }

        $legacy = [
            AlertType::OVERDUE->value, AlertType::AT_RISK->value,
            AlertType::LATE_START->value, AlertType::RUNNING_LONG->value,
        ];

        $found = [];
        foreach ($this->evaluator->evaluateAll($manuscript, $today) as $stage => $evaluation) {
            foreach ($evaluation->messages() as $type => $message) {
                if (in_array($type, $legacy, true)) {
                    $found[$stage][$type] = $message;
                }
            }
        }

        return $found;
    }

    /** Create what is missing (and notify the EIC once), resolve what has cleared. */
    private function sync(Manuscript $manuscript, array $wanted): array
    {
        $open    = ScheduleAlert::where('manuscript_id', $manuscript->id)->unresolved()->get();
        $created = 0;
        $resolved = 0;

        foreach ($open as $alert) {
            if (! isset($wanted[$alert->stage][$alert->type])) {
                $alert->update(['resolved_at' => now()]);
                $resolved++;
            }
        }

        foreach ($wanted as $stage => $types) {
            foreach ($types as $type => $message) {
                if ($open->contains(fn ($a) => $a->stage === $stage && $a->type === $type)) {
                    continue;
                }

                ScheduleAlert::create(['manuscript_id' => $manuscript->id, 'stage' => $stage, 'type' => $type, 'message' => $message]);
                $created++;

                $manuscript->journal?->eic?->notify(new ManuscriptNotification(
                    "Schedule alert for manuscript {$manuscript->reference_no}: {$message}",
                    route('eic.manuscripts.stage', $manuscript)
                ));
            }
        }

        return ['created' => $created, 'resolved' => $resolved];
    }

    /** An EIC reject (at initial assessment or final decision) ends the workflow; nothing is "late" after it. */
    private function isRejected(Manuscript $manuscript): bool
    {
        return EditorialFeedback::where('manuscript_id', $manuscript->id)
            ->where('role_type', 'eic')
            ->where('recommendation', 'reject')
            ->exists();
    }

}
