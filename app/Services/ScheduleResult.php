<?php

namespace App\Services;

/**
 * What a schedule change did, or (for preview / an unresolved conflict)
 * what it WOULD do.
 *
 *  applied         true once rows were written.
 *  needsResolution true when a locked stage is in the way and no
 *                  resolution was supplied; nothing was saved.
 *  changes         one entry per stage whose dates/duration change:
 *                  stage, is_target, previous_duration, new_duration,
 *                  previous_start/end, new_start/end (Y-m-d|null),
 *                  shift_days (change in end date), unlocked.
 *  conflicts       locked stages a shift runs into: stage, locked_start,
 *                  locked_end, would_start.
 *  unlocked        stages the chosen resolution unlocks.
 */
final class ScheduleResult
{
    public function __construct(
        public readonly bool $applied,
        public readonly bool $needsResolution,
        public readonly array $changes = [],
        public readonly array $conflicts = [],
        public readonly array $unlocked = [],
    ) {}

    public function toArray(): array
    {
        return [
            'applied'          => $this->applied,
            'needs_resolution' => $this->needsResolution,
            'changes'          => $this->changes,
            'conflicts'        => $this->conflicts,
            'unlocked'         => $this->unlocked,
        ];
    }
}
