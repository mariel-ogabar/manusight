<?php

namespace App\Enums;

/**
 * Lifecycle of an alert for ONE recipient (stored on schedule_alert_recipients,
 * added in Phase 2). UNREAD -> READ -> ACKNOWLEDGED -> RESOLVED.
 */
enum AlertState: string
{
    case UNREAD       = 'unread';
    case READ         = 'read';
    case ACKNOWLEDGED = 'acknowledged';
    case RESOLVED     = 'resolved';

    public function rank(): int
    {
        return match ($this) {
            self::UNREAD       => 1,
            self::READ         => 2,
            self::ACKNOWLEDGED => 3,
            self::RESOLVED     => 4,
        };
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function isOpen(): bool
    {
        return $this !== self::RESOLVED;
    }

    /** States only move forward; going backwards is refused. */
    public function canTransitionTo(self $next): bool
    {
        return $next->rank() > $this->rank();
    }
}
