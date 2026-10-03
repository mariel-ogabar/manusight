<?php

namespace App\Services\Monitoring;

use App\Enums\AlertType;
use App\Enums\StageStatus;
use Carbon\CarbonImmutable;

/**
 * Result of evaluating one stage_schedules row at a point in time.
 * Immutable and free of side effects; Phase 4 turns `findings` into alerts.
 */
final class StageEvaluation
{
    /**
     * @param list<string> $reasons   human-readable reasons behind the status
     * @param list<array{type:AlertType, message:string, role:string, meta?:array}> $findings
     * @param array{kind:string, previous:?float, new:int, scheduled:int}|null $mlRisk
     */
    public function __construct(
        public readonly string $stage,
        public readonly StageStatus $status,
        public readonly ?string $responsibleRole = null,
        public readonly array $reasons = [],
        public readonly array $findings = [],
        public readonly ?string $blockedReason = null,
        public readonly ?CarbonImmutable $dueDate = null,
        public readonly ?int $daysOverdue = null,
        public readonly ?int $daysRemaining = null,
        public readonly ?string $dayLabel = null,
        public readonly bool $dueToday = false,
        public readonly bool $urgent = false,
        public readonly ?array $mlRisk = null,
    ) {
    }

    public function has(AlertType $type): bool
    {
        foreach ($this->findings as $f) {
            if ($f['type'] === $type) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string,string> [alert type value => message] */
    public function messages(): array
    {
        $out = [];
        foreach ($this->findings as $f) {
            $out[$f['type']->value] = $f['message'];
        }

        return $out;
    }
}
