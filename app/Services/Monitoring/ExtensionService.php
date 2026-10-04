<?php

namespace App\Services\Monitoring;

use App\Enums\AlertType;
use App\Enums\AuditEvent;
use App\Models\Manuscript;
use App\Models\ScheduleAlert;
use App\Models\ScheduleChangeRequest;
use App\Models\StageSchedule;
use App\Models\User;
use App\Services\Alerts\AlertService;
use App\Services\AuditLogger;
use App\Services\TimelineScheduler;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Deadline extensions.
 *
 * An extension is a schedule_change_requests row with type = 'extension'.
 * It reuses the existing approve/decline endpoints in Eic\TimelineController,
 * which already run TimelineScheduler::adjust() (so the cascade, locked-stage
 * conflict handling and the schedule_adjustments trail all still apply).
 * This service only adds what is extension-specific:
 *   - who may ask: the manuscript's author for Revision, one of its
 *     reviewers for Peer Review
 *   - the request itself, with the previous and new end dates
 *   - the EXTENSION_* audit events and the EIC alert
 *
 * original_scheduled_end_date is never touched here; adjust() leaves it alone.
 */
class ExtensionService
{
    public const MAX_EXTENSION_DAYS = 30;

    public function __construct(
        private AuditLogger $audit,
        private AlertService $alerts,
    ) {
    }

    /** Stages this user may ask to extend on this manuscript. */
    public function stagesFor(User $user, Manuscript $manuscript): array
    {
        $stages = [];

        if ((int) $manuscript->user_id === (int) $user->id && $user->hasRole('author')) {
            $stages[] = 'revision';
        }

        if ($user->hasRole('reviewer') && $manuscript->reviewers()->where('users.id', $user->id)->exists()) {
            $stages[] = 'peer_review';
        }

        return $stages;
    }

    public function roleFor(string $stage): string
    {
        return $stage === 'revision' ? 'author' : 'reviewer';
    }

    public function request(User $actor, Manuscript $manuscript, string $stage, int $days, string $reason): ScheduleChangeRequest
    {
        $changeRequest = DB::transaction(function () use ($actor, $manuscript, $stage, $days, $reason) {
            $row = StageSchedule::where('manuscript_id', $manuscript->id)
                ->where('stage', $stage)->lockForUpdate()->first();

            if (! $row) {
                $this->fail('stage', 'This manuscript has no schedule yet.');
            }
            if ($row->isCompleted() || $row->is_skipped) {
                $this->fail('stage', 'This stage is already ' . ($row->is_skipped ? 'skipped' : 'completed') . '.');
            }
            if ($row->scheduled_duration + $days > TimelineScheduler::MAX_DURATION) {
                $this->fail('days', 'That would push the stage past the maximum schedule length.');
            }
            if (ScheduleChangeRequest::where('manuscript_id', $manuscript->id)->where('stage', $stage)->pending()->exists()) {
                $this->fail('stage', 'A request for this stage is already waiting for the EIC.');
            }

            $previousEnd = $row->scheduled_end_date;

            return ScheduleChangeRequest::create([
                'manuscript_id'     => $manuscript->id,
                'stage'             => $stage,
                'type'              => ScheduleChangeRequest::TYPE_EXTENSION,
                'requested_by'      => $actor->id,
                'requested_by_role' => $this->roleFor($stage),
                // The approve endpoint feeds this to adjust(): same start, longer duration.
                'proposed_duration' => $row->scheduled_duration + $days,
                'extension_days'    => $days,
                'previous_end_date' => $previousEnd?->toDateString(),
                'new_end_date'      => $previousEnd?->addDays($days)->toDateString(),
                'reason'            => $reason,
                'status'            => ScheduleChangeRequest::STATUS_PENDING,
            ]);
        });

        $label = ucwords(str_replace('_', ' ', $stage));

        $this->audit->record($manuscript, $stage, AuditEvent::EXTENSION_REQUESTED, [
            'end' => $changeRequest->previous_end_date?->toDateString(),
        ], [
            'end' => $changeRequest->new_end_date?->toDateString(),
            'extension_days' => $days,
            'request_id' => $changeRequest->id,
        ], $actor, $reason);

        try {
            $this->alerts->raise(
                $manuscript,
                $stage,
                AlertType::EXTENSION_REQUESTED,
                "Extension requested: {$label} on manuscript {$manuscript->reference_no}, +{$days} day(s). {$reason}",
                ['role' => 'eic', 'meta' => ['request_id' => $changeRequest->id, 'extension_days' => $days]],
            );
        } catch (\Throwable $e) {
            report($e); // an alert problem must never lose the request
        }

        return $changeRequest;
    }

    /**
     * Called by the EIC controller once an extension request is decided
     * (for approval: only after the schedule was actually changed).
     */
    public function recordDecision(ScheduleChangeRequest $changeRequest, User $by, bool $approved): void
    {
        if ($changeRequest->type !== ScheduleChangeRequest::TYPE_EXTENSION) {
            return;
        }

        $this->audit->record(
            $changeRequest->manuscript_id,
            $changeRequest->stage,
            $approved ? AuditEvent::EXTENSION_APPROVED : AuditEvent::EXTENSION_REJECTED,
            ['end' => $changeRequest->previous_end_date?->toDateString()],
            [
                'end' => $changeRequest->new_end_date?->toDateString(),
                'extension_days' => $changeRequest->extension_days,
                'request_id' => $changeRequest->id,
            ],
            $by,
            $changeRequest->decision_note ?? $changeRequest->reason,
        );

        // The EIC has decided, so the "extension requested" alert is done.
        ScheduleAlert::where('manuscript_id', $changeRequest->manuscript_id)
            ->where('stage', $changeRequest->stage)
            ->where('type', AlertType::EXTENSION_REQUESTED->value)
            ->unresolved()
            ->get()
            ->each(fn (ScheduleAlert $alert) => $this->alerts->resolveAuto($alert));
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
