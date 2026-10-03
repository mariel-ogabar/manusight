<?php

namespace App\Services;

use App\Models\EditorialFeedback;
use App\Models\Manuscript;
use App\Models\ScheduleAlert;
use App\Models\StageSchedule;
use App\Notifications\ManuscriptNotification;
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
     */
    public function conditions(Manuscript $manuscript, CarbonImmutable $today): array
    {
        if ($this->isRejected($manuscript)) {
            return [];
        }

        $current = is_object($manuscript->stage) ? ($manuscript->stage->value ?? '') : (string) $manuscript->stage;

        $atRiskFraction = (float) config('timeline.at_risk_fraction', self::AT_RISK_FRACTION);
        $runningLong    = (float) config('timeline.running_long_factor', self::RUNNING_LONG_FACTOR);
        $lateGrace      = (int) config('timeline.late_start_grace_days', self::LATE_START_GRACE_DAYS);
        $found   = [];
        $prevEnd = null; // actual end of the last completed stage, while nothing unfinished precedes

        foreach ($manuscript->stageSchedules->sortBy('position') as $row) {
            if ($row->is_skipped) {
                continue;
            }
            if ($row->isCompleted()) {
                $prevEnd = CarbonImmutable::instance($row->actual_end_date)->startOfDay();
                continue;
            }

            $stage   = $row->stage;
            $label   = $this->label($stage);
            $started = $row->actual_start_date !== null;
            $active  = $started || $stage === $current;
            $end     = $row->scheduled_end_date ? CarbonImmutable::instance($row->scheduled_end_date)->startOfDay() : null;

            if ($active && $end) {
                if ($today->gt($end)) {
                    $days = (int) $end->diffInDays($today);
                    $found[$stage][ScheduleAlert::TYPE_OVERDUE] = "{$label} is {$days} " . ($days === 1 ? 'day' : 'days') . " overdue (it was scheduled to end {$end->format('M j')}).";
                } else {
                    $left = (int) $today->diffInDays($end);
                    if ($left < $atRiskFraction * $row->scheduled_duration) {
                        $found[$stage][ScheduleAlert::TYPE_AT_RISK] = "{$label} is at risk: {$left} " . ($left === 1 ? 'day' : 'days') . " left of its {$row->scheduled_duration}-day schedule.";
                    }
                }
            }

            if ($started && $row->ml_estimated_duration !== null) {
                $elapsed   = (int) CarbonImmutable::instance($row->actual_start_date)->startOfDay()->diffInDays($today);
                $threshold = (float) $row->ml_estimated_duration * $runningLong;
                if ($elapsed > $threshold) {
                    $found[$stage][ScheduleAlert::TYPE_RUNNING_LONG] = "{$label} has run {$elapsed} days, over 125% of its " . number_format((float) $row->ml_estimated_duration, 1) . '-day ML estimate.';
                }
            }

            // TWG endorsement is a gap between revision/peer review and production, not a
            // scheduled stage, so production is not "late to start" while the manuscript waits there.
            $inEndorsementGap = $stage === 'production' && $current === 'twg_endorsement';

            if (! $started && $prevEnd && ! $inEndorsementGap && $prevEnd->diffInDays($today) > $lateGrace) {
                $gap = (int) $prevEnd->diffInDays($today);
                $found[$stage][ScheduleAlert::TYPE_LATE_START] = "{$label} has not started, {$gap} days after the previous stage ended.";
            }

            $prevEnd = null; // later stages cannot start before this unfinished one ends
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

    private function label(string $stage): string
    {
        return ucwords(str_replace('_', ' ', $stage));
    }
}
