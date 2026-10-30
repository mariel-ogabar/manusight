<?php

namespace App\Services\Alerts;

use App\Enums\AlertPriority;
use App\Enums\AlertType;
use App\Models\Manuscript;
use App\Models\ScheduleAlert;
use App\Services\Monitoring\StageEvaluation;
use App\Services\Monitoring\StageStatusEvaluator;
use App\Services\TimelineScheduler;
use Carbon\CarbonInterface;
use Throwable;

/**
 * Turns what StageStatusEvaluator finds into alerts: raise what is new,
 * escalate what got later, quietly refresh wording, resolve what cleared.
 * It reads schedules and writes only schedule_alerts (+ recipients, audit,
 * notifications); it never changes a date.
 */
class AlertEngine
{
    /** Types this engine owns. Others (extension, conflict, escalated) are raised elsewhere and never auto-resolved here. */
    private const MANAGED = [
        AlertType::OVERDUE, AlertType::AT_RISK, AlertType::LATE_START, AlertType::RUNNING_LONG,
        AlertType::APPROACHING_DEADLINE, AlertType::DEADLINE_URGENT, AlertType::AWAITING_ACTION,
        AlertType::BLOCKED, AlertType::REVIEWER_NO_RESPONSE, AlertType::AGREEMENT_PENDING,
        AlertType::ML_TIMELINE_RISK, AlertType::ML_ESTIMATE_UPDATED,
    ];

    public function __construct(
        private AlertService $alerts,
        private EscalationPolicy $policy,
        private StageStatusEvaluator $evaluator,
    ) {
    }

    /** @return list<string> */
    public static function managedTypes(): array
    {
        return array_map(fn (AlertType $t) => $t->value, self::MANAGED);
    }

    /**
     * @param array<string, StageEvaluation> $evaluations
     * @param list<string>|null $only restrict to these alert type values (the legacy DelayDetector passes its four)
     * @return array{created:int, resolved:int, escalated:int}
     */
    public function sync(Manuscript $manuscript, array $evaluations, ?array $only = null, bool $silent = false): array
    {
        $managed = $only ?? self::managedTypes();
        $wanted  = array_filter($this->wanted($evaluations), fn ($w) => in_array($w['type']->value, $managed, true));
        $open    = ScheduleAlert::where('manuscript_id', $manuscript->id)->unresolved()
            ->whereIn('type', $managed)->get();

        $totals = ['created' => 0, 'resolved' => 0, 'escalated' => 0];

        foreach ($open as $alert) {
            $w = $wanted[$alert->stage . '|' . $alert->type] ?? null;

            // Gone, or an ML alert whose estimate moved on: close it (a changed ML alert is raised again below).
            if (! $w || $this->mlChanged($alert, $w)) {
                $this->alerts->resolveAuto($alert);
                $totals['resolved']++;
            }
        }

        $open = $open->filter(fn ($a) => $a->resolved_at === null && $a->fresh()?->resolved_at === null);

        foreach ($wanted as $key => $w) {
            $existing = $open->first(fn ($a) => $a->stage . '|' . $a->type === $key);

            if (! $existing) {
                $created = $this->alerts->raise($manuscript, $w['stage'], $w['type'], $w['message'], [
                    'role' => $w['role'], 'meta' => $w['meta'], 'priority' => $w['priority'], 'level' => $w['level'], 'silent' => $silent,
                ]);
                $totals['created'] += $created ? 1 : 0;
                continue;
            }

            if ($w['level'] > $existing->escalation_level) {
                $this->alerts->escalate($existing, $manuscript, $w['level'], $w['message'], $w['priority'], $w['role'], $silent);
                $totals['escalated']++;
            } elseif ($existing->message !== $w['message']) {
                $existing->update(['message' => $w['message']]); // wording only (e.g. "3 days overdue"); no new notification
            }
        }

        return $totals;
    }

    /** @return array{checked:int, created:int, resolved:int, escalated:int, notified:int} */
    public function run(?CarbonInterface $now = null, bool $silent = false): array
    {
        $totals = ['checked' => 0, 'created' => 0, 'resolved' => 0, 'escalated' => 0, 'notified' => 0];

        $this->alerts->beginRun();
        try {
            if (! $silent) {
                $totals['notified'] += $this->alerts->flushPending();
            }

            Manuscript::notWithdrawn()
                ->whereHas('stageSchedules')
                ->with(['stageSchedules', 'feedbacks', 'journal.eic'])
                ->chunkById(100, function ($manuscripts) use ($now, $silent, &$totals) {
                    foreach ($manuscripts as $manuscript) {
                        try {
                            $r = $this->sync($manuscript, $this->evaluator->evaluateAll($manuscript, $now), null, $silent);
                            $totals['created']   += $r['created'];
                            $totals['resolved']  += $r['resolved'];
                            $totals['escalated'] += $r['escalated'];
                        } catch (Throwable $e) {
                            report($e); // one bad manuscript must not stop the run
                        }
                        $totals['checked']++;
                    }
                });
        } finally {
            $this->alerts->endRun();
        }

        return $totals;
    }

    /** Does the evaluator still report this alert's condition right now? */
    public function conditionStillActive(ScheduleAlert $alert): bool
    {
        if (! in_array(AlertType::from($alert->type), self::MANAGED, true)) {
            return false;
        }

        $manuscript = $alert->manuscript()->first();
        if (! $manuscript) {
            return false;
        }

        $manuscript->unsetRelation('stageSchedules');
        $manuscript->load('stageSchedules');

        return isset($this->wanted($this->evaluator->evaluateAll($manuscript))[$alert->stage . '|' . $alert->type]);
    }

    // ---- internals --------------------------------------------------------

    /**
     * What should be open right now, keyed "stage|type".
     * @param array<string, StageEvaluation> $evaluations
     * @return array<string, array{stage:string, type:AlertType, message:string, role:string, meta:array, priority:AlertPriority, level:int}>
     */
    private function wanted(array $evaluations): array
    {
        $out = [];

        foreach ($evaluations as $stage => $evaluation) {
            foreach ($evaluation->findings as $f) {
                /** @var AlertType $type */
                $type = $f['type'];
                $meta = $f['meta'] ?? [];

                $daysLate = match ($type) {
                    AlertType::OVERDUE              => (int) ($evaluation->daysOverdue ?? 0),
                    AlertType::REVIEWER_NO_RESPONSE => (int) ($meta['days_late'] ?? 0),
                    default                         => 0,
                };

                $out["{$stage}|{$type->value}"] = [
                    'stage'    => $stage,
                    'type'     => $type,
                    'message'  => $f['message'],
                    'role'     => $f['role'],
                    'meta'     => $meta,
                    'priority' => $type === AlertType::OVERDUE ? AlertPriority::forDaysOverdue($daysLate) : $type->defaultPriority(),
                    'level'    => $this->policy->levelForType($type, $daysLate),
                ];
            }

            if ($ml = $this->mlFinding($stage, $evaluation)) {
                $out["{$stage}|{$ml['type']->value}"] = $ml;
            }
        }

        return $out;
    }

    private function mlFinding(string $stage, StageEvaluation $evaluation): ?array
    {
        $risk = $evaluation->mlRisk;
        if (! $risk) {
            return null;
        }

        $label = ucwords(str_replace('_', ' ', $stage));
        $prev  = $risk['previous'] !== null ? ' (previous estimate ' . TimelineScheduler::roundDays($risk['previous']) . ' days)' : '';

        if ($risk['kind'] === 'risk') {
            $type    = AlertType::ML_TIMELINE_RISK;
            $message = "Timeline risk: the new ML estimate for {$label} is {$risk['new']} days{$prev}, longer than the {$risk['scheduled']}-day schedule. Apply it, keep the schedule, or adjust.";
        } else {
            $type    = AlertType::ML_ESTIMATE_UPDATED;
            $message = "Updated ML estimate for {$label}: {$risk['new']} days{$prev}, shorter than the {$risk['scheduled']}-day schedule. Apply it or keep the schedule.";
        }

        return [
            'stage' => $stage, 'type' => $type, 'message' => $message, 'role' => 'eic',
            'meta' => ['new' => $risk['new'], 'scheduled' => $risk['scheduled'], 'previous' => $risk['previous']],
            'priority' => $type->defaultPriority(), 'level' => 0,
        ];
    }

    /** An open ML alert is stale once its estimate or schedule differs from what is pending now. */
    private function mlChanged(ScheduleAlert $alert, array $w): bool
    {
        if (! in_array($w['type'], [AlertType::ML_TIMELINE_RISK, AlertType::ML_ESTIMATE_UPDATED], true)) {
            return false;
        }

        $old = $alert->meta ?? [];

        return ($old['new'] ?? null) !== $w['meta']['new'] || ($old['scheduled'] ?? null) !== $w['meta']['scheduled'];
    }
}
