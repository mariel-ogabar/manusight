<?php

namespace Tests\Unit;

use App\Enums\AlertPriority;
use App\Enums\AlertState;
use App\Enums\AlertType;
use App\Enums\StageStatus;
use App\Models\ScheduleAlert;
use Tests\TestCase;

/** Phase 1: monitoring config and enums. Pure; no database. */
class TimelineConfigAndEnumsTest extends TestCase
{
    public function test_config_defaults_match_the_spec(): void
    {
        $this->assertSame(3, config('timeline.approaching_days'));
        $this->assertSame(1, config('timeline.urgent_days'));
        $this->assertSame(0.2, config('timeline.at_risk_fraction'));
        $this->assertSame(1.25, config('timeline.running_long_factor'));
        $this->assertSame(2, config('timeline.late_start_grace_days'));
        $this->assertSame([0, 1, 3, 5], config('timeline.escalation'));
        $this->assertSame(['database'], config('timeline.channels.info'));
        $this->assertContains('mail', config('timeline.channels.urgent'));
    }

    public function test_stage_status_has_seven_values_and_the_specified_precedence(): void
    {
        $this->assertCount(7, StageStatus::cases());

        $order = [
            StageStatus::COMPLETED, StageStatus::BLOCKED, StageStatus::OVERDUE,
            StageStatus::AWAITING_ACTION, StageStatus::AT_RISK,
            StageStatus::APPROACHING_DEADLINE, StageStatus::ON_TRACK,
        ];
        for ($i = 0; $i < count($order) - 1; $i++) {
            $this->assertGreaterThan($order[$i + 1]->precedence(), $order[$i]->precedence());
        }

        $this->assertSame(StageStatus::BLOCKED, StageStatus::highest(StageStatus::OVERDUE, StageStatus::BLOCKED));
        $this->assertSame(StageStatus::OVERDUE, StageStatus::highest(StageStatus::AT_RISK, StageStatus::OVERDUE));
        $this->assertSame(StageStatus::ON_TRACK, StageStatus::highest());
        $this->assertFalse(StageStatus::ON_TRACK->needsAttention());
        $this->assertTrue(StageStatus::BLOCKED->needsAttention());
    }

    public function test_alert_priority_channels_keep_info_off_email(): void
    {
        $this->assertSame(['database'], AlertPriority::INFO->channels());
        $this->assertContains('mail', AlertPriority::WARNING->channels());
        $this->assertContains('mail', AlertPriority::CRITICAL->channels());
        $this->assertTrue(AlertPriority::CRITICAL->atLeast(AlertPriority::URGENT));
    }

    public function test_overdue_priority_becomes_critical_at_five_days(): void
    {
        $this->assertSame(AlertPriority::URGENT, AlertPriority::forDaysOverdue(1));
        $this->assertSame(AlertPriority::URGENT, AlertPriority::forDaysOverdue(4));
        $this->assertSame(AlertPriority::CRITICAL, AlertPriority::forDaysOverdue(5));
    }

    public function test_alert_state_only_moves_forward(): void
    {
        $this->assertTrue(AlertState::UNREAD->canTransitionTo(AlertState::READ));
        $this->assertTrue(AlertState::READ->canTransitionTo(AlertState::ACKNOWLEDGED));
        $this->assertFalse(AlertState::ACKNOWLEDGED->canTransitionTo(AlertState::READ));
        $this->assertFalse(AlertState::RESOLVED->isOpen());
    }

    public function test_schedule_alert_constants_delegate_to_alert_type(): void
    {
        $this->assertSame(AlertType::OVERDUE->value, ScheduleAlert::TYPE_OVERDUE);
        $this->assertSame('at_risk', ScheduleAlert::TYPE_AT_RISK);
        $this->assertSame('late_start', ScheduleAlert::TYPE_LATE_START);
        $this->assertSame('running_long', ScheduleAlert::TYPE_RUNNING_LONG);
        $this->assertSame(count(AlertType::values()), count(array_unique(AlertType::values())));
        foreach (AlertType::cases() as $type) {
            $this->assertNotSame('', $type->label());
            $this->assertInstanceOf(AlertPriority::class, $type->defaultPriority());
        }
    }
}
