<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Models\Manuscript;
use App\Models\ScheduleAdjustment;
use App\Models\User;
use App\Models\WorkflowAuditLog;

/**
 * Single writer for workflow_audit_logs. Phase 2 provides the generic
 * record() plus the dual-write used by TimelineScheduler; later phases
 * call record() for the remaining events.
 */
class AuditLogger
{
    public function record(
        Manuscript|int $manuscript,
        ?string $stage,
        AuditEvent $event,
        mixed $previous = null,
        mixed $new = null,
        User|int|null $performedBy = null,
        ?string $reason = null,
    ): WorkflowAuditLog {
        return WorkflowAuditLog::create([
            'manuscript_id'  => $manuscript instanceof Manuscript ? $manuscript->id : $manuscript,
            'stage'          => $stage,
            'event_type'     => $event->value,
            'previous_value' => $previous,
            'new_value'      => $new,
            'performed_by'   => $performedBy instanceof User ? $performedBy->id : $performedBy,
            'reason'         => $reason !== null ? mb_substr($reason, 0, 255) : null,
        ]);
    }

    /** Mirror a schedule_adjustments row (the existing audit trail) into the new log. */
    public function fromAdjustment(ScheduleAdjustment $adjustment): WorkflowAuditLog
    {
        return $this->record(
            $adjustment->manuscript_id,
            $adjustment->stage,
            AuditEvent::fromScheduleAction($adjustment->action),
            [
                'duration' => $adjustment->previous_duration,
                'start'    => $adjustment->previous_start?->toDateString(),
                'end'      => $adjustment->previous_end?->toDateString(),
            ],
            [
                'duration' => $adjustment->new_duration,
                'start'    => $adjustment->new_start?->toDateString(),
                'end'      => $adjustment->new_end?->toDateString(),
                'action'   => $adjustment->action,
            ],
            $adjustment->user_id,
            $adjustment->reason,
        );
    }
}
