<?php

namespace App\Services\Alerts;

use App\Enums\AlertType;

/**
 * Escalation ladder from config('timeline.escalation') (default 0,1,3,5 days).
 *
 *   level 0  responsible user (and the type's usual recipients)
 *   level 1  reminder to the same people
 *   level 2  + editor and EIC
 *   level 3  + EIC and publication director
 *
 * Only alert types that measure "days late" escalate; the rest stay at level 0.
 */
class EscalationPolicy
{
    private const ESCALATING = [AlertType::OVERDUE, AlertType::REVIEWER_NO_RESPONSE];

    public function escalates(AlertType $type): bool
    {
        return in_array($type, self::ESCALATING, true);
    }

    /** Ladder position for a number of days late: the highest threshold reached. */
    public function levelFor(int $daysLate): int
    {
        $ladder = array_values((array) config('timeline.escalation', [0, 1, 3, 5]));
        $level  = 0;

        foreach ($ladder as $i => $threshold) {
            if ($daysLate >= (int) $threshold) {
                $level = $i;
            }
        }

        return $level;
    }

    public function levelForType(AlertType $type, int $daysLate): int
    {
        return $this->escalates($type) ? $this->levelFor($daysLate) : 0;
    }

    /** Extra roles that join the alert at a level. @return list<string> */
    public function extraRolesAt(int $level): array
    {
        return match (true) {
            $level >= 3 => ['editor', 'eic', 'publication_director'],
            $level >= 2 => ['editor', 'eic'],
            default     => [],
        };
    }

    public function label(int $level): string
    {
        return match (true) {
            $level >= 3 => 'Escalated to EIC and publication director',
            $level >= 2 => 'Escalated to editor and EIC',
            $level >= 1 => 'Reminder',
            default     => 'New alert',
        };
    }
}
