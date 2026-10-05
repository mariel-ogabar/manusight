<?php

namespace App\Services;

use DomainException;

/**
 * Thrown by TimelineScheduler when a request breaks a scheduling rule
 * (completed/skipped/locked stage, bad duration, nothing pending). The
 * EIC controller turns these into a 422; they are never a server error.
 */
class ScheduleException extends DomainException
{
    public static function stageNotFound(string $stage): self
    {
        return new self("No schedule exists for stage '{$stage}'.");
    }

    public static function stageCompleted(string $stage): self
    {
        return new self("The {$stage} stage is already complete and can no longer be changed.");
    }

    public static function stageSkipped(string $stage): self
    {
        return new self("The {$stage} stage is skipped and has no schedule to change.");
    }

    public static function stageLocked(string $stage): self
    {
        return new self("The {$stage} stage is locked. Unlock it before changing its duration.");
    }

    public static function invalidDuration(int $min, int $max): self
    {
        return new self("Duration must be a whole number of days from {$min} to {$max}.");
    }

    public static function durationOrEndDateRequired(): self
    {
        return new self('Provide a duration or an end date.');
    }

    public static function endBeforeStart(): self
    {
        return new self('The end date cannot be before the stage start date.');
    }

    public static function durationEndDateMismatch(): self
    {
        return new self('The duration and end date do not match.');
    }

    public static function startsBeforePreviousEnds(string $stage, string $previousStage, string $previousEnd): self
    {
        return new self(ucwords(str_replace('_', ' ', $stage)) . ' cannot start before ' . ucwords(str_replace('_', ' ', $previousStage)) . " ends ({$previousEnd}). Pick a later start date.");
    }

    public static function endsAfterNextStarts(string $stage, string $nextStage, string $nextStart): self
    {
        return new self(ucwords(str_replace('_', ' ', $stage)) . ' cannot end on or after the day ' . ucwords(str_replace('_', ' ', $nextStage)) . " starts ({$nextStart}). Move that stage first or pick an earlier end date.");
    }

    public static function noPendingMlUpdate(string $stage): self
    {
        return new self("There is no pending ML update for the {$stage} stage.");
    }

    public static function invalidResolution(string $value): self
    {
        return new self("Unknown conflict resolution '{$value}'.");
    }
}
