<?php

namespace App\Enums;

/**
 * Computed status of one scheduled stage. Precedence (highest wins):
 * COMPLETED > BLOCKED > OVERDUE > AWAITING_ACTION > AT_RISK >
 * APPROACHING_DEADLINE > ON_TRACK. "Blocked" is deliberately not "overdue":
 * a stage waiting on a dependency is not late.
 */
enum StageStatus: string
{
    case ON_TRACK            = 'on_track';
    case APPROACHING_DEADLINE = 'approaching_deadline';
    case AT_RISK             = 'at_risk';
    case AWAITING_ACTION     = 'awaiting_action';
    case BLOCKED             = 'blocked';
    case OVERDUE             = 'overdue';
    case COMPLETED           = 'completed';

    /** Higher number wins when several conditions apply. */
    public function precedence(): int
    {
        return match ($this) {
            self::COMPLETED            => 7,
            self::BLOCKED              => 6,
            self::OVERDUE              => 5,
            self::AWAITING_ACTION      => 4,
            self::AT_RISK              => 3,
            self::APPROACHING_DEADLINE => 2,
            self::ON_TRACK             => 1,
        };
    }

    /** Pick the winning status from a list of candidates (ON_TRACK if empty). */
    public static function highest(self ...$candidates): self
    {
        $winner = self::ON_TRACK;
        foreach ($candidates as $candidate) {
            if ($candidate->precedence() > $winner->precedence()) {
                $winner = $candidate;
            }
        }

        return $winner;
    }

    public function label(): string
    {
        return match ($this) {
            self::ON_TRACK             => 'On Track',
            self::APPROACHING_DEADLINE => 'Approaching Deadline',
            self::AT_RISK              => 'At Risk',
            self::AWAITING_ACTION      => 'Awaiting Action',
            self::BLOCKED              => 'Blocked',
            self::OVERDUE              => 'Overdue',
            self::COMPLETED            => 'Completed',
        };
    }

    /** Tailwind colour family used by status badges. */
    public function color(): string
    {
        return match ($this) {
            self::ON_TRACK             => 'green',
            self::APPROACHING_DEADLINE => 'yellow',
            self::AT_RISK              => 'orange',
            self::AWAITING_ACTION      => 'blue',
            self::BLOCKED              => 'gray',
            self::OVERDUE              => 'red',
            self::COMPLETED            => 'emerald',
        };
    }

    /** Needs-attention statuses (everything except on track / completed). */
    public function needsAttention(): bool
    {
        return ! in_array($this, [self::ON_TRACK, self::COMPLETED], true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
