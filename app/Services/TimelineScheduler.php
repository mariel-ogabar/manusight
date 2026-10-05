<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Models\HistoricalBaseline;
use App\Models\Manuscript;
use App\Models\ScheduleAdjustment;
use App\Models\StageSchedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Owns the SYSTEM SCHEDULED timeline: the working schedule the EIC edits.
 *
 * Pure Laravel logic, no HTTP. It never writes to ml_predictions, so the
 * ML estimate (and actual_days, the only training target) is untouched.
 *
 * Dates are calendar days with an INCLUSIVE end date:
 * start Oct 4 + 14 days = Oct 4 .. Oct 17; the next stage starts Oct 18.
 *
 * Authorization (who may call the mutating methods) is the controller's
 * job; this class only enforces scheduling rules.
 */
class TimelineScheduler
{
    public const RESOLUTION_UNLOCK_AND_SHIFT = 'unlock_and_shift';
    public const RESOLUTION_KEEP_LOCKED      = 'keep_locked';

    /** False while TimelineBackfill replays history: rebuilt rows are not events that just happened. */
    private bool $auditEvents = true;

    public const MIN_DURATION = 1;
    public const MAX_DURATION = 365;

    /**
     * Last-resort durations, used only when a stage has neither an ML
     * prediction nor a historical baseline, so scheduled_duration is
     * never empty. ml_estimated_duration stays null in that case.
     */
    public const DEFAULT_DURATIONS = [
        'initial_assessment' => 3,
        'peer_review'        => 14,
        'revision'           => 7,
        'production'         => 5,
        'publication'        => 2,
    ];

    /**
     * Whole scheduled days from a raw ML value: round half up, at least
     * 1, at most MAX_DURATION. 11.25 -> 11, 8.5 -> 9, 0.3 -> 1.
     */
    /** Run $callback without writing SCHEDULE_CREATED / STAGE_COMPLETED audit events (backfill). */
    public function withoutAuditEvents(callable $callback): mixed
    {
        $previous = $this->auditEvents;
        $this->auditEvents = false;

        try {
            return $callback();
        } finally {
            $this->auditEvents = $previous;
        }
    }

    /** True when the EIC sets every date by hand (config timeline.scheduling_mode = manual). */
    public static function isManual(): bool
    {
        return config('timeline.scheduling_mode', 'manual') === 'manual';
    }

    public static function roundDays(float|int|string $days): int
    {
        $rounded = (int) round((float) $days);

        return min(self::MAX_DURATION, max(self::MIN_DURATION, $rounded));
    }

    // ------------------------------------------------------------------
    // Initialize
    // ------------------------------------------------------------------

    /**
     * Create the five stage_schedules rows from the manuscript's
     * ml_predictions and lay the dates out from the submission date.
     * Idempotent: if rows already exist they are returned untouched.
     *
     * @return Collection<int, StageSchedule> ordered by position
     */
    public function initialize(Manuscript $manuscript, ?CarbonInterface $startDate = null): Collection
    {
        return DB::transaction(function () use ($manuscript, $startDate) {
            $existing = StageSchedule::where('manuscript_id', $manuscript->id)
                ->orderBy('position')
                ->get();

            if ($existing->isNotEmpty()) {
                return $existing;
            }

            $predictions = $manuscript->mlPredictions()->get()->keyBy('stage');
            $baselines   = HistoricalBaseline::all()->keyBy('stage');

            // Manual mode: no dates are invented. The rows exist (with the ML estimate
            // as a suggested duration) and the EIC schedules each stage on a calendar.
            // An explicit $startDate (seeders, backfill) still lays dates out.
            $layoutDates = ! self::isManual() || $startDate !== null;

            $cursor = CarbonImmutable::parse(
                ($startDate ?? $manuscript->created_at ?? now())->toDateString()
            );

            $rows = collect();

            foreach (StageSchedule::STAGES as $stage => $position) {
                $ml = $predictions->get($stage)?->predicted_days;

                $duration = $ml !== null
                    ? self::roundDays($ml)
                    : $this->fallbackDuration($stage, $baselines->get($stage));

                $end = $cursor->addDays($duration - 1);

                $rows->push(StageSchedule::create([
                    'manuscript_id'         => $manuscript->id,
                    'stage'                 => $stage,
                    'position'              => $position,
                    'ml_estimated_duration' => $ml,
                    'scheduled_duration'    => $duration,
                    'scheduled_start_date'  => $layoutDates ? $cursor->toDateString() : null,
                    'scheduled_end_date'    => $layoutDates ? $end->toDateString() : null,
                    // Frozen at creation; extensions never rewrite these. In manual mode
                    // they are frozen when the EIC first sets the dates (see setDates()).
                    'original_scheduled_duration' => $layoutDates ? $duration : null,
                    'original_scheduled_end_date' => $layoutDates ? $end->toDateString() : null,
                ]));

                $cursor = $end->addDay();
            }

            if ($this->auditEvents) {
                app(AuditLogger::class)->record($manuscript, null, AuditEvent::SCHEDULE_CREATED, null, [
                    'stages' => $rows->mapWithKeys(fn (StageSchedule $r) => [$r->stage => [
                        'ml_estimated_duration' => $r->ml_estimated_duration,
                        'scheduled_duration'    => $r->scheduled_duration,
                        'start'                 => $r->scheduled_start_date?->toDateString(),
                        'end'                   => $r->scheduled_end_date?->toDateString(),
                    ]])->all(),
                ]);
            }

            return $rows;
        });
    }

    private function fallbackDuration(string $stage, ?HistoricalBaseline $baseline): int
    {
        if ($baseline && $baseline->mean_days !== null && $baseline->sample_size >= 1) {
            return self::roundDays($baseline->mean_days);
        }

        return self::DEFAULT_DURATIONS[$stage];
    }

    // ------------------------------------------------------------------
    // EIC actions
    // ------------------------------------------------------------------

    /**
     * What adjust() would do, without saving anything. Same inputs and
     * same conflict handling, so the UI preview always matches the save.
     */
    public function preview(
        Manuscript $manuscript,
        string $stage,
        ?int $duration = null,
        ?CarbonInterface $endDate = null,
        ?string $resolution = null,
    ): ScheduleResult {
        $this->assertResolution($resolution);

        return $this->changeDuration(
            $manuscript, $stage, $duration, $endDate, null, null, $resolution,
            ScheduleAdjustment::ACTION_MANUAL_ADJUST, persist: false, mlApply: false,
        );
    }

    /**
     * Change a stage's scheduled duration (or end date) and cascade the
     * dates of the stages after it. Two-phase:
     *  - If the shift runs into a locked stage and no $resolution was
     *    supplied, NOTHING is saved and the result has needsResolution
     *    true plus the conflict list.
     *  - Otherwise stage_schedules and schedule_adjustments are written
     *    in one transaction.
     * $action lets the change-request approval reuse this path with
     * ScheduleAdjustment::ACTION_REQUEST_APPROVED.
     */
    public function adjust(
        Manuscript $manuscript,
        string $stage,
        ?int $duration = null,
        ?CarbonInterface $endDate = null,
        ?User $actor = null,
        ?string $reason = null,
        ?string $resolution = null,
        string $action = ScheduleAdjustment::ACTION_MANUAL_ADJUST,
    ): ScheduleResult {
        $this->assertResolution($resolution);

        $result = DB::transaction(fn () => $this->changeDuration(
            $manuscript, $stage, $duration, $endDate, $actor, $reason, $resolution,
            $action, persist: true, mlApply: false,
        ));

        // Phase 4: a changed date can clear (or move) an alert; re-evaluate after the commit.
        app(\App\Services\Monitoring\StageMonitor::class)->refreshSafely($manuscript);

        return $result;
    }

    /**
     * Take the new ML estimate: scheduled duration becomes the (rounded)
     * ml_estimated_duration, the manual-adjust flag is cleared, the
     * pending flag is cleared, and later unlocked stages are re-laid out.
     * Same two-phase conflict handling as adjust().
     */
    public function applyMlUpdate(
        Manuscript $manuscript,
        string $stage,
        ?User $actor = null,
        ?string $resolution = null,
    ): ScheduleResult {
        $this->assertResolution($resolution);

        $result = DB::transaction(fn () => $this->changeDuration(
            $manuscript, $stage, null, null, $actor, null, $resolution,
            ScheduleAdjustment::ACTION_APPLY_ML, persist: true, mlApply: true,
        ));

        app(\App\Services\Monitoring\StageMonitor::class)->refreshSafely($manuscript);

        return $result;
    }

    /**
     * Decline the new ML estimate: scheduled duration and dates stay as
     * they are, the new ml_estimated_duration is kept, the pending flag
     * is cleared, and an audit row is written.
     */
    public function keepSchedule(Manuscript $manuscript, string $stage, ?User $actor = null, ?string $reason = null): StageSchedule
    {
        $row = DB::transaction(function () use ($manuscript, $stage, $actor, $reason) {
            $row = $this->requireRow($this->loadRows($manuscript, true), $stage);

            if (! $row->ml_update_pending) {
                throw ScheduleException::noPendingMlUpdate($stage);
            }

            $row->update(['ml_update_pending' => false]);

            $this->audit($manuscript, $stage, ScheduleAdjustment::ACTION_KEEP_SCHEDULE, $actor, [
                'previous_duration' => $row->scheduled_duration,
                'new_duration'      => $row->scheduled_duration,
                'previous_start'    => $row->scheduled_start_date?->toDateString(),
                'previous_end'      => $row->scheduled_end_date?->toDateString(),
                'new_start'         => $row->scheduled_start_date?->toDateString(),
                'new_end'           => $row->scheduled_end_date?->toDateString(),
                'reason'            => $reason,
            ]);

            return $row;
        });

        app(\App\Services\Monitoring\StageMonitor::class)->refreshSafely($manuscript);

        return $row;
    }

    /**
     * MANUAL SCHEDULING: the EIC picks a stage's start and end date on a calendar.
     * Both dates are inclusive; the duration is derived from them. Nothing else
     * is moved. A stage cannot start before the previous scheduled stage ends or
     * end on/after the day the next one starts (a completed stage counts by its
     * ACTUAL end), so the dates always stay in workflow order.
     */
    public function setDates(
        Manuscript $manuscript,
        string $stage,
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        ?User $actor = null,
        ?string $reason = null,
    ): ScheduleResult {
        $result = DB::transaction(function () use ($manuscript, $stage, $startDate, $endDate, $actor, $reason) {
            $rows   = $this->loadRows($manuscript, true);
            $target = $this->requireRow($rows, $stage);

            if ($target->isCompleted()) {
                throw ScheduleException::stageCompleted($stage);
            }
            if ($target->is_skipped) {
                throw ScheduleException::stageSkipped($stage);
            }
            if ($target->is_locked) {
                throw ScheduleException::stageLocked($stage);
            }

            $start = $this->date($startDate);
            $end   = $this->date($endDate);

            if ($end->lt($start)) {
                throw ScheduleException::endBeforeStart();
            }

            $duration = (int) $start->diffInDays($end) + 1;

            if ($duration < self::MIN_DURATION || $duration > self::MAX_DURATION) {
                throw ScheduleException::invalidDuration(self::MIN_DURATION, self::MAX_DURATION);
            }

            $this->assertInOrder($rows, $target, $start, $end);

            $previous = [
                'duration' => $target->scheduled_duration,
                'start'    => $target->scheduled_start_date?->toDateString(),
                'end'      => $target->scheduled_end_date?->toDateString(),
            ];

            if ($previous['start'] === $start->toDateString() && $previous['end'] === $end->toDateString()) {
                return new ScheduleResult(false, false);
            }

            $update = [
                'scheduled_duration'         => $duration,
                'scheduled_start_date'       => $start->toDateString(),
                'scheduled_end_date'         => $end->toDateString(),
                'manual_adjusted_duration'   => $duration,
                'is_manually_adjusted'       => true,
            ];

            // The first time dates are set is the original plan; later edits never rewrite it.
            if ($target->original_scheduled_end_date === null) {
                $update['original_scheduled_end_date'] = $end->toDateString();
                $update['original_scheduled_duration'] = $duration;
            }

            $target->update($update);

            $this->audit($manuscript, $stage, ScheduleAdjustment::ACTION_MANUAL_ADJUST, $actor, [
                'previous_duration' => $previous['duration'],
                'new_duration'      => $duration,
                'previous_start'    => $previous['start'],
                'previous_end'      => $previous['end'],
                'new_start'         => $start->toDateString(),
                'new_end'           => $end->toDateString(),
                'reason'            => $reason,
            ]);

            return new ScheduleResult(true, false, [[
                'stage'             => $stage,
                'is_target'         => true,
                'previous_duration' => $previous['duration'],
                'new_duration'      => $duration,
                'previous_start'    => $previous['start'],
                'previous_end'      => $previous['end'],
                'new_start'         => $start->toDateString(),
                'new_end'           => $end->toDateString(),
                'shift_days'        => $previous['end'] ? (int) CarbonImmutable::parse($previous['end'])->diffInDays($end, false) : null,
                'unlocked'          => false,
            ]]);
        });

        app(\App\Services\Monitoring\StageMonitor::class)->refreshSafely($manuscript);

        return $result;
    }

    /** Keep a manually chosen range between the stage before it and the stage after it. */
    private function assertInOrder(Collection $rows, StageSchedule $target, CarbonImmutable $start, CarbonImmutable $end): void
    {
        $before = $rows->filter(fn (StageSchedule $r) => $r->position < $target->position && ! $r->is_skipped)
            ->sortByDesc('position');

        foreach ($before as $prev) {
            $prevEnd = $prev->isCompleted() ? $prev->actual_end_date : $prev->scheduled_end_date;
            if ($prevEnd === null) {
                continue; // that stage has no dates yet, nothing to compare with
            }
            $prevEnd = $this->date($prevEnd);
            if ($start->lte($prevEnd)) {
                throw ScheduleException::startsBeforePreviousEnds($target->stage, $prev->stage, $prevEnd->format('M j, Y'));
            }
            break; // the nearest dated earlier stage is the only one that matters
        }

        $after = $rows->filter(fn (StageSchedule $r) => $r->position > $target->position && ! $r->is_skipped && ! $r->isCompleted())
            ->sortBy('position');

        foreach ($after as $next) {
            if ($next->scheduled_start_date === null) {
                continue;
            }
            $nextStart = $this->date($next->scheduled_start_date);
            if ($end->gte($nextStart)) {
                throw ScheduleException::endsAfterNextStarts($target->stage, $next->stage, $nextStart->format('M j, Y'));
            }
            break;
        }
    }

    public function lock(Manuscript $manuscript, string $stage, ?User $actor = null, ?string $reason = null): StageSchedule
    {
        return $this->setLocked($manuscript, $stage, true, $actor, $reason);
    }

    public function unlock(Manuscript $manuscript, string $stage, ?User $actor = null, ?string $reason = null): StageSchedule
    {
        return $this->setLocked($manuscript, $stage, false, $actor, $reason);
    }

    private function setLocked(Manuscript $manuscript, string $stage, bool $locked, ?User $actor, ?string $reason): StageSchedule
    {
        return DB::transaction(function () use ($manuscript, $stage, $locked, $actor, $reason) {
            $row = $this->requireRow($this->loadRows($manuscript, true), $stage);

            if ($locked) {
                if ($row->isCompleted()) {
                    throw ScheduleException::stageCompleted($stage);
                }
                if ($row->is_skipped) {
                    throw ScheduleException::stageSkipped($stage);
                }
            }

            if ($row->is_locked === $locked) {
                return $row; // already in that state, nothing to record
            }

            $row->update(['is_locked' => $locked]);

            $this->audit(
                $manuscript,
                $stage,
                $locked ? ScheduleAdjustment::ACTION_LOCK : ScheduleAdjustment::ACTION_UNLOCK,
                $actor,
                [
                    'previous_duration' => $row->scheduled_duration,
                    'new_duration'      => $row->scheduled_duration,
                    'previous_start'    => $row->scheduled_start_date?->toDateString(),
                    'previous_end'      => $row->scheduled_end_date?->toDateString(),
                    'new_start'         => $row->scheduled_start_date?->toDateString(),
                    'new_end'           => $row->scheduled_end_date?->toDateString(),
                    'reason'            => $reason,
                ]
            );

            return $row;
        });
    }

    // ------------------------------------------------------------------
    // Workflow hooks (called next to the existing actual-duration writes)
    //
    // These run inside live editorial actions, so a manuscript with no
    // schedule rows yet (not initialized / not backfilled) is a quiet
    // no-op, never an error.
    // ------------------------------------------------------------------

    /** Record the real start of a stage. Never overwrites an existing start. */
    public function markStarted(Manuscript $manuscript, string $stage, ?CarbonInterface $at = null): ?StageSchedule
    {
        $row = StageSchedule::where('manuscript_id', $manuscript->id)->where('stage', $stage)->first();

        if (! $row || $row->actual_start_date !== null) {
            return $row;
        }

        $row->update(['actual_start_date' => ($at ?? now())->toDateString()]);

        app(\App\Services\Monitoring\StageMonitor::class)->refreshSafely($manuscript);

        return $row;
    }

    /**
     * Record the real end of a stage, store actual_duration, then
     * re-lay out the stages after it. Only actual_* values, the pending
     * flag and downstream DATES change; ml_estimated_duration and
     * scheduled_duration are never touched.
     *
     * $actualDays lets the caller pass the same value it already writes
     * to ml_predictions.actual_days. If omitted it is the inclusive
     * calendar-day count between the actual start and end.
     */
    public function markCompleted(
        Manuscript $manuscript,
        string $stage,
        ?CarbonInterface $at = null,
        ?float $actualDays = null,
    ): ScheduleResult {
        $result = DB::transaction(function () use ($manuscript, $stage, $at, $actualDays) {
            $rows = $this->loadRows($manuscript, true);
            $row  = $rows->get($stage);

            if (! $row || $row->isCompleted()) {
                return new ScheduleResult(false, false);
            }

            $end   = $this->date($at ?? now());
            $start = $row->actual_start_date ? $this->date($row->actual_start_date) : null;

            $row->update([
                'actual_end_date'   => $end->toDateString(),
                'actual_duration'   => $actualDays ?? ($start ? max(1, (int) $start->diffInDays($end) + 1) : null),
                'ml_update_pending' => false,
            ]);

            if ($this->auditEvents) {
                app(AuditLogger::class)->record($manuscript, $stage, AuditEvent::STAGE_COMPLETED, null, [
                    'actual_start'       => $row->actual_start_date?->toDateString(),
                    'actual_end'         => $row->actual_end_date?->toDateString(),
                    'actual_duration'    => $row->actual_duration,
                    'scheduled_duration' => $row->scheduled_duration,
                    'scheduled_end'      => $row->scheduled_end_date?->toDateString(),
                    'ml_estimated'       => $row->ml_estimated_duration,
                ]);
            }

            return $this->relayout($manuscript, $rows);
        });

        app(\App\Services\Monitoring\StageMonitor::class)->refreshSafely($manuscript);
        $this->syncConflictAlerts($manuscript, $result);

        return $result;
    }

    /**
     * Skip (or un-skip) a stage, then re-lay out. Used for Revision: it
     * exists only if the EIC chooses minor/major revision. A completed
     * stage is never skipped; asking is a quiet no-op.
     */
    public function skipStage(Manuscript $manuscript, string $stage, bool $skipped = true, ?User $actor = null): ScheduleResult
    {
        $result = DB::transaction(function () use ($manuscript, $stage, $skipped, $actor) {
            $rows = $this->loadRows($manuscript, true);
            $row  = $rows->get($stage);

            if (! $row || $row->is_skipped === $skipped || ($skipped && $row->isCompleted())) {
                return new ScheduleResult(false, false);
            }

            $row->update(['is_skipped' => $skipped]);

            return $this->relayout($manuscript, $rows, $actor);
        });

        $this->syncConflictAlerts($manuscript, $result);

        return $result;
    }

    /**
     * Re-open a completed stage, e.g. Revision when a manuscript goes back
     * for a second revision round. The actual START is kept (the first
     * episode's start); the actual end and duration are cleared so the stage
     * is active again and its next completion records the LAST episode's
     * end. Quiet no-op if the stage is not completed.
     */
    public function reopenStage(Manuscript $manuscript, string $stage, ?User $actor = null): ScheduleResult
    {
        $result = DB::transaction(function () use ($manuscript, $stage, $actor) {
            $rows = $this->loadRows($manuscript, true);
            $row  = $rows->get($stage);

            if (! $row || ! $row->isCompleted()) {
                return new ScheduleResult(false, false);
            }

            $row->update(['actual_end_date' => null, 'actual_duration' => null]);

            return $this->relayout($manuscript, $rows, $actor);
        });

        $this->syncConflictAlerts($manuscript, $result);

        return $result;
    }

    /**
     * An AUTOMATIC re-layout (stage completed, skipped or reopened) that runs
     * into a locked stage never moves it; it reports the overlap. Tell the EIC
     * once per stage, and close those alerts when a later re-layout is clean.
     * Never lets an alert problem break the workflow action.
     */
    private function syncConflictAlerts(Manuscript $manuscript, ScheduleResult $result): void
    {
        try {
            $alerts = app(\App\Services\Alerts\AlertService::class);

            foreach ($result->conflicts as $conflict) {
                $label = ucwords(str_replace('_', ' ', $conflict['stage']));
                $alerts->raise(
                    $manuscript,
                    $conflict['stage'],
                    \App\Enums\AlertType::SCHEDULE_CONFLICT,
                    "Schedule conflict on manuscript {$manuscript->reference_no}: {$label} is locked "
                        . "({$conflict['locked_start']} to {$conflict['locked_end']}) but the previous stage now ends "
                        . "so that it would start on {$conflict['would_start']}. Unlock it or adjust the schedule.",
                    ['role' => 'eic', 'meta' => $conflict],
                );
            }

            if ($result->conflicts === []) {
                \App\Models\ScheduleAlert::where('manuscript_id', $manuscript->id)
                    ->where('type', \App\Enums\AlertType::SCHEDULE_CONFLICT->value)
                    ->unresolved()
                    ->get()
                    ->each(fn ($alert) => $alerts->resolveAuto($alert));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    // ------------------------------------------------------------------
    // Core
    // ------------------------------------------------------------------

    private function changeDuration(
        Manuscript $manuscript,
        string $stage,
        ?int $duration,
        ?CarbonInterface $endDate,
        ?User $actor,
        ?string $reason,
        ?string $resolution,
        string $action,
        bool $persist,
        bool $mlApply,
    ): ScheduleResult {
        $rows   = $this->loadRows($manuscript, $persist);
        $target = $this->requireRow($rows, $stage);

        if ($target->isCompleted()) {
            throw ScheduleException::stageCompleted($stage);
        }
        if ($target->is_skipped) {
            throw ScheduleException::stageSkipped($stage);
        }
        if ($target->is_locked) {
            throw ScheduleException::stageLocked($stage);
        }

        if ($mlApply) {
            if (! $target->ml_update_pending || $target->ml_estimated_duration === null) {
                throw ScheduleException::noPendingMlUpdate($stage);
            }
            $newDuration = self::roundDays($target->ml_estimated_duration);
        } else {
            $newDuration = $this->targetDuration($target, $duration, $endDate);
        }

        if ($newDuration < self::MIN_DURATION || $newDuration > self::MAX_DURATION) {
            throw ScheduleException::invalidDuration(self::MIN_DURATION, self::MAX_DURATION);
        }

        // Nothing to do for a manual edit that changes nothing. (Applying
        // an ML update must still clear the pending flag and be audited.)
        if (! $mlApply && $newDuration === $target->scheduled_duration) {
            return new ScheduleResult(false, false);
        }

        [$plan, $conflicts, $unlocked] = $this->resolve(
            $rows, [$stage => $newDuration], $resolution, $this->anchor($manuscript)
        );

        $changes = $this->buildChanges($rows, $plan, $stage, $unlocked);

        if ($conflicts && $resolution === null) {
            return new ScheduleResult(false, true, $changes, $conflicts);
        }

        if (! $persist) {
            return new ScheduleResult(false, false, $changes, $conflicts, $unlocked);
        }

        // ---- write ----
        $previous = [
            'duration' => $target->scheduled_duration,
            'start'    => $target->scheduled_start_date?->toDateString(),
            'end'      => $target->scheduled_end_date?->toDateString(),
        ];

        $target->update(array_merge(
            [
                'scheduled_duration'   => $newDuration,
                'scheduled_start_date' => $plan[$stage]['start']?->toDateString(),
                'scheduled_end_date'   => $plan[$stage]['end']?->toDateString(),
            ],
            $mlApply
                ? ['manual_adjusted_duration' => null, 'is_manually_adjusted' => false, 'ml_update_pending' => false]
                : ['manual_adjusted_duration' => $newDuration, 'is_manually_adjusted' => true]
        ));

        $this->audit($manuscript, $stage, $action, $actor, [
            'previous_duration' => $previous['duration'],
            'new_duration'      => $newDuration,
            'previous_start'    => $previous['start'],
            'previous_end'      => $previous['end'],
            'new_start'         => $plan[$stage]['start']?->toDateString(),
            'new_end'           => $plan[$stage]['end']?->toDateString(),
            'reason'            => $reason,
        ]);

        $this->writePlan($manuscript, $rows, $plan, $unlocked, $actor, $stage);

        return new ScheduleResult(true, false, $changes, $conflicts, $unlocked);
    }

    /**
     * Re-lay out after an automatic event (completion, skip). There is no
     * EIC to ask, so locked stages stay exactly where they are and any
     * overlap is reported in the result instead of being moved.
     */
    private function relayout(Manuscript $manuscript, Collection $rows, ?User $actor = null): ScheduleResult
    {
        [$plan, $conflicts] = $this->layout($rows, [], [], $this->anchor($manuscript));

        $changes = $this->buildChanges($rows, $plan, null, []);

        $this->writePlan($manuscript, $rows, $plan, [], $actor, null);

        return new ScheduleResult($changes !== [], false, $changes, $conflicts);
    }

    /**
     * Lay the stages out in order from the first active stage.
     *  - skipped stages are ignored (their dates are left alone)
     *  - completed stages never move; the next stage starts the day
     *    after their ACTUAL end
     *  - otherwise the next stage starts the day after the previous
     *    stage's scheduled end
     *  - locked stages are pinned in place; if the previous stage now
     *    ends on/after the locked start, that is reported as a conflict
     *    (never silently moved). Stages named in $unlocked are treated as
     *    unlocked.
     *
     * @return array{0: array<string, array>, 1: array<int, array>}
     */
    private function layout(Collection $rows, array $durations, array $unlocked, CarbonImmutable $anchor): array
    {
        $plan      = [];
        $conflicts = [];
        $cursor    = null;

        // Manual mode: dates never cascade. Only a stage whose duration is being
        // changed moves, and only its own end date (start stays where the EIC put it).
        if (self::isManual()) {
            foreach ($rows as $stage => $row) {
                $start    = $row->scheduled_start_date ? $this->date($row->scheduled_start_date) : null;
                $end      = $row->scheduled_end_date ? $this->date($row->scheduled_end_date) : null;
                $duration = $durations[$stage] ?? $row->scheduled_duration;

                if (array_key_exists($stage, $durations) && $start) {
                    $end = $start->addDays($duration - 1);
                }

                $plan[$stage] = ['start' => $start, 'end' => $end, 'duration' => $duration];
            }

            return [$plan, []];
        }

        foreach ($rows as $stage => $row) {
            $start = $row->scheduled_start_date ? $this->date($row->scheduled_start_date) : null;
            $end   = $row->scheduled_end_date ? $this->date($row->scheduled_end_date) : null;

            $plan[$stage] = ['start' => $start, 'end' => $end, 'duration' => $row->scheduled_duration];

            if ($row->is_skipped) {
                continue;
            }

            if ($row->isCompleted()) {
                $cursor = $this->date($row->actual_end_date)->addDay();
                continue;
            }

            $pinned = $row->is_locked && ! in_array($stage, $unlocked, true) && $start && $end;

            if ($pinned) {
                if ($cursor && $cursor->gt($start)) {
                    $conflicts[] = [
                        'stage'        => $stage,
                        'locked_start' => $start->toDateString(),
                        'locked_end'   => $end->toDateString(),
                        'would_start'  => $cursor->toDateString(),
                    ];
                }
                $cursor = $end->addDay();
                continue;
            }

            $duration = $durations[$stage] ?? $row->scheduled_duration;
            $newStart = $cursor ?? $start ?? $anchor;
            $newEnd   = $newStart->addDays($duration - 1);

            $plan[$stage] = ['start' => $newStart, 'end' => $newEnd, 'duration' => $duration];
            $cursor       = $newEnd->addDay();
        }

        return [$plan, $conflicts];
    }

    /**
     * Apply the EIC's conflict choice.
     *  null              report conflicts as they are
     *  keep_locked       locked stages stay put (overlap accepted)
     *  unlock_and_shift  conflicting locked stages are unlocked and
     *                    moved; repeats in case the shift runs into a
     *                    further locked stage.
     *
     * @return array{0: array, 1: array, 2: array<int, string>}
     */
    private function resolve(Collection $rows, array $durations, ?string $resolution, CarbonImmutable $anchor): array
    {
        $unlocked = [];

        do {
            [$plan, $conflicts] = $this->layout($rows, $durations, $unlocked, $anchor);

            $newlyUnlocked = [];
            if ($resolution === self::RESOLUTION_UNLOCK_AND_SHIFT) {
                $newlyUnlocked = array_values(array_diff(array_column($conflicts, 'stage'), $unlocked));
                $unlocked      = array_merge($unlocked, $newlyUnlocked);
            }
        } while ($newlyUnlocked !== []);

        return [$plan, $conflicts, $unlocked];
    }

    private function buildChanges(Collection $rows, array $plan, ?string $targetStage, array $unlocked): array
    {
        $changes = [];

        foreach ($rows as $stage => $row) {
            if ($row->is_skipped || $row->isCompleted()) {
                continue;
            }

            $prevStart = $row->scheduled_start_date ? $this->date($row->scheduled_start_date) : null;
            $prevEnd   = $row->scheduled_end_date ? $this->date($row->scheduled_end_date) : null;
            $p         = $plan[$stage];

            $isTarget = $stage === $targetStage;
            $moved    = ! $this->sameDate($prevStart, $p['start']) || ! $this->sameDate($prevEnd, $p['end']);
            $unlock   = in_array($stage, $unlocked, true);

            if (! $isTarget && ! $moved && ! $unlock) {
                continue;
            }

            $changes[] = [
                'stage'             => $stage,
                'is_target'         => $isTarget,
                'previous_duration' => $row->scheduled_duration,
                'new_duration'      => $p['duration'],
                'previous_start'    => $prevStart?->toDateString(),
                'previous_end'      => $prevEnd?->toDateString(),
                'new_start'         => $p['start']?->toDateString(),
                'new_end'           => $p['end']?->toDateString(),
                'shift_days'        => ($prevEnd && $p['end']) ? (int) $prevEnd->diffInDays($p['end']) : null,
                'unlocked'          => $unlock,
            ];
        }

        return $changes;
    }

    /**
     * Persist the planned dates for every stage except $exceptStage (the
     * edited stage, already written by the caller). Each unlock and each
     * date shift gets its own audit row.
     */
    private function writePlan(
        Manuscript $manuscript,
        Collection $rows,
        array $plan,
        array $unlocked,
        ?User $actor,
        ?string $exceptStage,
    ): void {
        foreach ($rows as $stage => $row) {
            if ($stage === $exceptStage || $row->is_skipped || $row->isCompleted()) {
                continue;
            }

            $prevStart = $row->scheduled_start_date?->toDateString();
            $prevEnd   = $row->scheduled_end_date?->toDateString();
            $newStart  = $plan[$stage]['start']?->toDateString();
            $newEnd    = $plan[$stage]['end']?->toDateString();

            if (in_array($stage, $unlocked, true)) {
                $row->update(['is_locked' => false]);

                $this->audit($manuscript, $stage, ScheduleAdjustment::ACTION_UNLOCK, $actor, [
                    'previous_duration' => $row->scheduled_duration,
                    'new_duration'      => $row->scheduled_duration,
                    'previous_start'    => $prevStart,
                    'previous_end'      => $prevEnd,
                    'new_start'         => $prevStart,
                    'new_end'           => $prevEnd,
                    'reason'            => 'Unlocked to resolve a schedule conflict.',
                ]);
            }

            if ($prevStart === $newStart && $prevEnd === $newEnd) {
                continue;
            }

            $row->update(['scheduled_start_date' => $newStart, 'scheduled_end_date' => $newEnd]);

            $this->audit($manuscript, $stage, ScheduleAdjustment::ACTION_CASCADE_SHIFT, $actor, [
                'previous_duration' => $row->scheduled_duration,
                'new_duration'      => $row->scheduled_duration,
                'previous_start'    => $prevStart,
                'previous_end'      => $prevEnd,
                'new_start'         => $newStart,
                'new_end'           => $newEnd,
                'reason'            => null,
            ]);
        }
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function targetDuration(StageSchedule $target, ?int $duration, ?CarbonInterface $endDate): int
    {
        if ($endDate === null) {
            return $duration ?? throw ScheduleException::durationOrEndDateRequired();
        }

        if (! $target->scheduled_start_date) {
            throw ScheduleException::stageNotFound($target->stage);
        }

        $start = $this->date($target->scheduled_start_date);
        $end   = $this->date($endDate);

        if ($end->lt($start)) {
            throw ScheduleException::endBeforeStart();
        }

        $derived = (int) $start->diffInDays($end) + 1;

        if ($duration !== null && $duration !== $derived) {
            throw ScheduleException::durationEndDateMismatch();
        }

        return $derived;
    }

    /** @return Collection<string, StageSchedule> keyed by stage, ordered by position */
    private function loadRows(Manuscript $manuscript, bool $lock = false): Collection
    {
        $query = StageSchedule::where('manuscript_id', $manuscript->id)->orderBy('position');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get()->keyBy('stage');
    }

    private function requireRow(Collection $rows, string $stage): StageSchedule
    {
        return $rows->get($stage) ?? throw ScheduleException::stageNotFound($stage);
    }

    private function assertResolution(?string $resolution): void
    {
        if ($resolution !== null && ! in_array($resolution, [
            self::RESOLUTION_UNLOCK_AND_SHIFT,
            self::RESOLUTION_KEEP_LOCKED,
        ], true)) {
            throw ScheduleException::invalidResolution($resolution);
        }
    }

    private function anchor(Manuscript $manuscript): CarbonImmutable
    {
        return $this->date($manuscript->created_at ?? now());
    }

    private function date(CarbonInterface $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value->toDateString());
    }

    private function sameDate(?CarbonImmutable $a, ?CarbonImmutable $b): bool
    {
        return ($a === null && $b === null) || ($a !== null && $b !== null && $a->equalTo($b));
    }

    private function audit(Manuscript $manuscript, string $stage, string $action, ?User $actor, array $data): void
    {
        $adjustment = ScheduleAdjustment::create(array_merge($data, [
            'manuscript_id' => $manuscript->id,
            'stage'         => $stage,
            'user_id'       => $actor?->id,
            'action'        => $action,
        ]));

        // Dual-write: schedule_adjustments feeds the timeline history component,
        // workflow_audit_logs is the unified audit trail.
        app(AuditLogger::class)->fromAdjustment($adjustment);
    }
}
