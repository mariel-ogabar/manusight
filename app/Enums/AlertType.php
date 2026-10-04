<?php

namespace App\Enums;

/**
 * Every alert type. The first four values are the existing
 * ScheduleAlert::TYPE_* strings and must not change (stored in schedule_alerts.type).
 */
enum AlertType: string
{
    // Existing (Phase 5 DelayDetector)
    case OVERDUE      = 'overdue';
    case AT_RISK      = 'at_risk';
    case LATE_START   = 'late_start';
    case RUNNING_LONG = 'running_long';

    // Monitoring engine
    case APPROACHING_DEADLINE = 'approaching_deadline';
    case DEADLINE_URGENT      = 'deadline_urgent';
    case AWAITING_ACTION      = 'awaiting_action';
    case BLOCKED              = 'blocked';
    case REVIEWER_NO_RESPONSE = 'reviewer_no_response';
    case AGREEMENT_PENDING    = 'agreement_pending';

    // ML and scheduling
    case ML_TIMELINE_RISK     = 'ml_timeline_risk';
    case ML_ESTIMATE_UPDATED  = 'ml_estimate_updated';
    case SCHEDULE_CONFLICT    = 'schedule_conflict';
    case EXTENSION_REQUESTED  = 'extension_requested';

    // Escalation
    case STAGE_ESCALATED      = 'stage_escalated';

    public function label(): string
    {
        return match ($this) {
            self::OVERDUE              => 'Stage overdue',
            self::AT_RISK              => 'Stage at risk',
            self::LATE_START           => 'Late start',
            self::RUNNING_LONG         => 'Running long',
            self::APPROACHING_DEADLINE => 'Deadline approaching',
            self::DEADLINE_URGENT      => 'Deadline urgent',
            self::AWAITING_ACTION      => 'Awaiting action',
            self::BLOCKED              => 'Blocked',
            self::REVIEWER_NO_RESPONSE => 'Reviewer has not responded',
            self::AGREEMENT_PENDING    => 'Author agreement pending',
            self::ML_TIMELINE_RISK     => 'Timeline risk',
            self::ML_ESTIMATE_UPDATED  => 'Updated ML estimate',
            self::SCHEDULE_CONFLICT    => 'Schedule conflict',
            self::EXTENSION_REQUESTED  => 'Extension requested',
            self::STAGE_ESCALATED      => 'Stage escalated',
        };
    }

    /** Starting priority; overdue/escalation priority also depends on days overdue. */
    public function defaultPriority(): AlertPriority
    {
        return match ($this) {
            self::OVERDUE, self::DEADLINE_URGENT, self::SCHEDULE_CONFLICT => AlertPriority::URGENT,
            self::STAGE_ESCALATED                                          => AlertPriority::CRITICAL,
            self::AT_RISK, self::LATE_START, self::RUNNING_LONG,
            self::APPROACHING_DEADLINE, self::AWAITING_ACTION,
            self::REVIEWER_NO_RESPONSE, self::AGREEMENT_PENDING,
            self::ML_TIMELINE_RISK, self::ML_ESTIMATE_UPDATED,
            self::EXTENSION_REQUESTED                                      => AlertPriority::WARNING,
            self::BLOCKED                                                  => AlertPriority::INFO,
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $t) => $t->value, self::cases());
    }
}
