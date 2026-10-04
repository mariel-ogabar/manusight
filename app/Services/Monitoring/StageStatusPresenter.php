<?php

namespace App\Services\Monitoring;

use App\Enums\StageStatus;
use App\Models\StageSchedule;
use App\Services\TimelineScheduler;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Turns a stage_schedules row (and, optionally, a live StageEvaluation) into
 * the display facts the timeline UI needs: badge, countdown, blocked reason,
 * "Day N of M" and the ML update variant. Pure formatting, no queries.
 *
 * The badge uses the status cached on the row by the monitor; the live
 * evaluation only adds the explanation (reasons, blocked reason), so a row
 * with no evaluation still renders correctly.
 */
class StageStatusPresenter
{
    /** Full class strings (Tailwind only generates classes it can see written out). */
    private const BADGES = [
        'on_track'             => 'bg-green-100 text-green-700',
        'approaching_deadline' => 'bg-yellow-100 text-yellow-800',
        'at_risk'              => 'bg-orange-100 text-orange-700',
        'awaiting_action'      => 'bg-blue-100 text-blue-700',
        'blocked'              => 'bg-gray-200 text-gray-700',
        'overdue'              => 'bg-red-100 text-red-700',
        'completed'            => 'bg-emerald-100 text-emerald-700',
    ];

    private const COUNTDOWN_TONE = [
        'overdue' => 'text-red-600 font-semibold',
        'urgent'  => 'text-orange-600 font-semibold',
        'normal'  => 'text-gray-500',
    ];

    /**
     * @return array{
     *   status:string, label:string, badge:string, show:bool,
     *   countdown:?string, countdown_tone:string, days_overdue:?int, days_left:?int,
     *   day_label:?string, blocked_reason:?string, reasons:list<string>,
     *   responsible_role:?string, original_end:?string, current_end:?string
     * }
     */
    public function present(StageSchedule $row, ?StageEvaluation $evaluation = null, ?CarbonInterface $now = null): array
    {
        $today = CarbonImmutable::instance($now ?? now())->startOfDay();

        $finished = $row->actual_end_date !== null;
        $status   = $finished
            ? StageStatus::COMPLETED
            : (StageStatus::tryFrom((string) $row->status) ?? StageStatus::ON_TRACK);

        // A finished stage never shows a stale unfinished status.
        $skipped = (bool) $row->is_skipped;

        [$countdown, $tone, $overdueDays, $daysLeft] = $skipped || $finished
            ? [null, 'normal', null, null]
            : $this->countdown($row, $status, $evaluation, $today);

        return [
            'status'           => $status->value,
            'label'            => $status->label(),
            'badge'            => self::BADGES[$status->value],
            'show'             => ! $skipped,
            'countdown'        => $countdown,
            'countdown_tone'   => self::COUNTDOWN_TONE[$tone],
            'days_overdue'     => $overdueDays,
            'days_left'        => $daysLeft,
            'day_label'        => $skipped || $finished ? null : ($evaluation?->dayLabel ?? $this->dayLabel($row, $today)),
            'blocked_reason'   => $status === StageStatus::BLOCKED ? $evaluation?->blockedReason : null,
            'reasons'          => $skipped || $finished ? [] : array_values($evaluation?->reasons ?? []),
            'responsible_role' => $evaluation?->responsibleRole,
            'original_end'     => $row->original_scheduled_end_date?->toDateString(),
            'current_end'      => $row->scheduled_end_date?->toDateString(),
        ];
    }

    /**
     * ML update card variant for a row with ml_update_pending:
     *  - 'risk'    the new estimate is longer than the schedule  -> TIMELINE RISK
     *  - 'shorter' the new estimate is shorter                    -> UPDATED ML ESTIMATE
     * Null when nothing is pending.
     *
     * @return array{kind:string, title:string, previous:?float, new:float, scheduled:int}|null
     */
    public function mlCard(StageSchedule $row): ?array
    {
        if (! $row->ml_update_pending || $row->ml_estimated_duration === null) {
            return null;
        }

        $new       = (float) $row->ml_estimated_duration;
        $scheduled = (int) $row->scheduled_duration;
        $risk      = TimelineScheduler::roundDays($new) > $scheduled;

        return [
            'kind'      => $risk ? 'risk' : 'shorter',
            'title'     => $risk ? 'TIMELINE RISK' : 'UPDATED ML ESTIMATE',
            'previous'  => $row->previous_ml_estimated_duration !== null ? (float) $row->previous_ml_estimated_duration : null,
            'new'       => $new,
            'scheduled' => $scheduled,
        ];
    }

    /** @return array{0:?string, 1:string, 2:?int, 3:?int} countdown text, tone, days overdue, days left */
    private function countdown(StageSchedule $row, StageStatus $status, ?StageEvaluation $evaluation, CarbonImmutable $today): array
    {
        $end = $evaluation?->dueDate ?? ($row->scheduled_end_date ? CarbonImmutable::instance($row->scheduled_end_date)->startOfDay() : null);

        if ($end === null || $status === StageStatus::BLOCKED) {
            return [null, 'normal', null, null]; // blocked is not late: no countdown
        }

        $days = (int) $today->diffInDays($end, false); // negative once past

        if ($days < 0 || $status === StageStatus::OVERDUE) {
            $late = max(1, abs($days));

            return [$late . ' ' . ($late === 1 ? 'day' : 'days') . ' overdue', 'overdue', $late, null];
        }

        if ($days === 0) {
            return ['Due today', 'urgent', null, 0];
        }

        $urgentDays = (int) config('timeline.urgent_days', 1);
        $tone       = $days <= $urgentDays ? 'urgent' : 'normal';

        // Only count down once the stage is under way or close; a far-off pending stage stays quiet.
        $started = $row->actual_start_date !== null || $row->scheduled_start_date === null || $row->scheduled_start_date->lte($today);
        if (! $started && $days > (int) config('timeline.approaching_days', 3)) {
            return [null, 'normal', null, $days];
        }

        return [$days === 1 ? 'Due tomorrow' : "{$days} days left", $tone, null, $days];
    }

    private function dayLabel(StageSchedule $row, CarbonImmutable $today): ?string
    {
        $start = $row->actual_start_date ?? $row->scheduled_start_date;
        if ($start === null || $row->scheduled_duration === null || CarbonImmutable::instance($start)->startOfDay()->gt($today)) {
            return null;
        }

        $day = (int) CarbonImmutable::instance($start)->startOfDay()->diffInDays($today) + 1;

        return 'Day ' . $day . ' of ' . $row->scheduled_duration;
    }
}
