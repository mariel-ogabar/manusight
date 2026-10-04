<?php

namespace App\Enums;

enum AlertPriority: string
{
    case INFO     = 'info';
    case WARNING  = 'warning';
    case URGENT   = 'urgent';
    case CRITICAL = 'critical';

    public function rank(): int
    {
        return match ($this) {
            self::INFO     => 1,
            self::WARNING  => 2,
            self::URGENT   => 3,
            self::CRITICAL => 4,
        };
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::INFO     => 'blue',
            self::WARNING  => 'yellow',
            self::URGENT   => 'red',
            self::CRITICAL => 'purple',
        };
    }

    /**
     * Notification channels for this priority, from config/timeline.php.
     * INFO is in-app only so an hourly monitor cannot flood inboxes.
     *
     * @return list<string>
     */
    public function channels(): array
    {
        $default = $this === self::INFO ? ['database'] : ['database', 'mail'];

        return array_values((array) config("timeline.channels.{$this->value}", $default));
    }

    /**
     * Priority for an overdue stage: URGENT, becoming CRITICAL once the
     * highest escalation threshold (default 5 days) is reached.
     */
    public static function forDaysOverdue(int $days): self
    {
        $ladder   = (array) config('timeline.escalation', [0, 1, 3, 5]);
        $critical = $ladder ? max($ladder) : 5;

        return $days >= $critical && $critical > 0 ? self::CRITICAL : self::URGENT;
    }

    public function atLeast(self $other): bool
    {
        return $this->rank() >= $other->rank();
    }
}
