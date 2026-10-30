<?php

namespace App\Enums;

/**
 * The 19 workflow audit events (workflow_audit_logs.event_type).
 * Stored as the case NAME (e.g. "MANUALLY_ADJUSTED"), which is also the value.
 */
enum AuditEvent: string
{
    case ML_ESTIMATE_CREATED  = 'ML_ESTIMATE_CREATED';
    case ML_ESTIMATE_UPDATED  = 'ML_ESTIMATE_UPDATED';
    case SCHEDULE_CREATED     = 'SCHEDULE_CREATED';
    case MANUALLY_ADJUSTED    = 'MANUALLY_ADJUSTED';
    case LOCKED               = 'LOCKED';
    case UNLOCKED             = 'UNLOCKED';
    case ML_UPDATE_ACCEPTED   = 'ML_UPDATE_ACCEPTED';
    case ML_UPDATE_REJECTED   = 'ML_UPDATE_REJECTED';
    case DEADLINE_APPROACHING = 'DEADLINE_APPROACHING';
    case STAGE_OVERDUE        = 'STAGE_OVERDUE';
    case STAGE_ESCALATED      = 'STAGE_ESCALATED';
    case EXTENSION_REQUESTED  = 'EXTENSION_REQUESTED';
    case EXTENSION_APPROVED   = 'EXTENSION_APPROVED';
    case EXTENSION_REJECTED   = 'EXTENSION_REJECTED';
    case ALERT_CREATED        = 'ALERT_CREATED';
    case ALERT_ACKNOWLEDGED   = 'ALERT_ACKNOWLEDGED';
    case ALERT_RESOLVED       = 'ALERT_RESOLVED';
    case STAGE_COMPLETED      = 'STAGE_COMPLETED';
    case WITHDRAWN            = 'WITHDRAWN';

    /** Map a schedule_adjustments.action to its audit event. */
    public static function fromScheduleAction(string $action): self
    {
        return match ($action) {
            'apply_ml'      => self::ML_UPDATE_ACCEPTED,
            'keep_schedule' => self::ML_UPDATE_REJECTED,
            'lock'          => self::LOCKED,
            'unlock'        => self::UNLOCKED,
            // manual_adjust, cascade_shift, request_approved
            default         => self::MANUALLY_ADJUSTED,
        };
    }
}
