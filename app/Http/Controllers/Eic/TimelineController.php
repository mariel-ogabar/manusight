<?php

namespace App\Http\Controllers\Eic;

use App\Http\Controllers\Controller;
use App\Models\Manuscript;
use App\Models\ScheduleAdjustment;
use App\Models\ScheduleChangeRequest;
use App\Models\StageSchedule;
use App\Notifications\ManuscriptNotification;
use App\Services\Monitoring\ExtensionService;
use App\Services\ScheduleException;
use App\Services\ScheduleResult;
use App\Services\TimelineScheduler;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * The EIC's controls over the SYSTEM SCHEDULED timeline.
 *
 * Two checks guard every action: the route sits inside the existing
 * role:eic group, AND the signed-in EIC must be the EIC of THIS
 * manuscript's journal (another journal's EIC gets a 403).
 *
 * The scheduling rules live in TimelineScheduler; this class only
 * authorizes, validates, calls it, and turns the result into JSON (for the
 * timeline modal's fetch calls) or a redirect (plain form posts).
 */
class TimelineController extends Controller
{
    public function __construct(private TimelineScheduler $scheduler)
    {
    }

    // ------------------------------------------------------------------
    // Schedule actions
    // ------------------------------------------------------------------

    /** Read-only: what adjust() would do. Saves nothing. */
    public function preview(Request $request, Manuscript $manuscript, string $stage): JsonResponse
    {
        $this->authorizeEic($manuscript);
        $data = $this->validateAdjustment($request, $stage);

        try {
            $result = $this->scheduler->preview(
                $manuscript,
                $stage,
                isset($data['duration']) ? (int) $data['duration'] : null,
                $this->date($data['end_date'] ?? null),
                $data['resolution'] ?? null,
            );
        } catch (ScheduleException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($result->toArray());
    }

    public function adjust(Request $request, Manuscript $manuscript, string $stage): JsonResponse|RedirectResponse
    {
        $this->authorizeEic($manuscript);
        $data = $this->validateAdjustment($request, $stage);

        return $this->run($request, 'Schedule updated.', fn () => $this->scheduler->adjust(
            $manuscript,
            $stage,
            isset($data['duration']) ? (int) $data['duration'] : null,
            $this->date($data['end_date'] ?? null),
            Auth::user(),
            $data['reason'] ?? null,
            $data['resolution'] ?? null,
        ));
    }

    /**
     * Manuscripts submitted before the timeline existed (or whose schedule rows were never
     * created) have no stage schedule, so the modal only shows the ML table. This creates the
     * rows (no dates in manual mode) so the EIC can set each stage's dates. Idempotent.
     */
    public function initializeSchedule(Request $request, Manuscript $manuscript): JsonResponse|RedirectResponse
    {
        $this->authorizeEic($manuscript);

        return $this->run($request, 'Schedule set up. Open Timeline Estimation and use "Set dates" on each stage.', function () use ($manuscript) {
            $this->scheduler->initialize($manuscript);

            return null;
        });
    }

    /**
     * Manual scheduling: the EIC picks the start and end date of a stage on a
     * calendar. Saves exactly those two dates; no other stage moves.
     */
    public function setDates(Request $request, Manuscript $manuscript, string $stage): JsonResponse|RedirectResponse
    {
        $this->authorizeEic($manuscript);
        $data = $this->validateStage($request, $stage, [
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
            'reason'     => ['nullable', 'string', 'max:255'],
        ]);

        return $this->run($request, 'Schedule saved.', fn () => $this->scheduler->setDates(
            $manuscript,
            $stage,
            CarbonImmutable::parse($data['start_date']),
            CarbonImmutable::parse($data['end_date']),
            Auth::user(),
            $data['reason'] ?? null,
        ));
    }

    public function applyMl(Request $request, Manuscript $manuscript, string $stage): JsonResponse|RedirectResponse
    {
        $this->authorizeEic($manuscript);
        $data = $this->validateStage($request, $stage, [
            'resolution' => ['nullable', Rule::in($this->resolutions())],
        ]);

        return $this->run($request, 'ML estimate applied to the schedule.', fn () => $this->scheduler->applyMlUpdate(
            $manuscript,
            $stage,
            Auth::user(),
            $data['resolution'] ?? null,
        ));
    }

    public function keep(Request $request, Manuscript $manuscript, string $stage): JsonResponse|RedirectResponse
    {
        $this->authorizeEic($manuscript);
        $data = $this->validateStage($request, $stage, ['reason' => ['nullable', 'string', 'max:255']]);

        return $this->run($request, 'Current schedule kept.', function () use ($manuscript, $stage, $data) {
            $this->scheduler->keepSchedule($manuscript, $stage, Auth::user(), $data['reason'] ?? null);
        });
    }

    public function lock(Request $request, Manuscript $manuscript, string $stage): JsonResponse|RedirectResponse
    {
        $this->authorizeEic($manuscript);
        $data = $this->validateStage($request, $stage, ['reason' => ['nullable', 'string', 'max:255']]);

        return $this->run($request, 'Stage locked.', function () use ($manuscript, $stage, $data) {
            $this->scheduler->lock($manuscript, $stage, Auth::user(), $data['reason'] ?? null);
        });
    }

    public function unlock(Request $request, Manuscript $manuscript, string $stage): JsonResponse|RedirectResponse
    {
        $this->authorizeEic($manuscript);
        $data = $this->validateStage($request, $stage, ['reason' => ['nullable', 'string', 'max:255']]);

        return $this->run($request, 'Stage unlocked.', function () use ($manuscript, $stage, $data) {
            $this->scheduler->unlock($manuscript, $stage, Auth::user(), $data['reason'] ?? null);
        });
    }

    // ------------------------------------------------------------------
    // Change requests (the EIC's decision; creating them is Phase 6)
    // ------------------------------------------------------------------

    /**
     * Approve a pending request. Runs the same adjust() path as a manual
     * edit, so a locked-stage conflict still needs the EIC's resolution
     * and nothing is saved (the request stays pending) until it is given.
     * The requester's reason is what lands in the audit row.
     */
    public function approveRequest(Request $request, Manuscript $manuscript, ScheduleChangeRequest $changeRequest): JsonResponse|RedirectResponse
    {
        $this->authorizeEic($manuscript);
        $this->assertDecidable($manuscript, $changeRequest);

        $data = $request->validate([
            'resolution'    => ['nullable', Rule::in($this->resolutions())],
            'decision_note' => ['nullable', 'string', 'max:255'],
        ]);

        return $this->run($request, 'Change request approved.', function () use ($manuscript, $changeRequest, $data) {
            $result = DB::transaction(function () use ($manuscript, $changeRequest, $data) {
                $result = $this->scheduler->adjust(
                    $manuscript,
                    $changeRequest->stage,
                    $changeRequest->proposed_duration,
                    null,
                    Auth::user(),
                    $changeRequest->reason,
                    $data['resolution'] ?? null,
                    ScheduleAdjustment::ACTION_REQUEST_APPROVED,
                );

                // An unresolved locked-stage conflict saved nothing, so the
                // request must stay pending too.
                if (! $result->needsResolution) {
                    $changeRequest->update([
                        'status'        => ScheduleChangeRequest::STATUS_APPROVED,
                        'decided_by'    => Auth::id(),
                        'decided_at'    => now(),
                        'decision_note' => $data['decision_note'] ?? null,
                    ]);
                }

                return $result;
            });

            if (! $result->needsResolution) {
                app(ExtensionService::class)->recordDecision($changeRequest->fresh(), Auth::user(), true);
                $this->notifyRequester($manuscript, $changeRequest, true);
            }

            return $result;
        });
    }

    /** Decline a pending request. Changes nothing in the schedule. */
    public function declineRequest(Request $request, Manuscript $manuscript, ScheduleChangeRequest $changeRequest): JsonResponse|RedirectResponse
    {
        $this->authorizeEic($manuscript);
        $this->assertDecidable($manuscript, $changeRequest);

        $data = $request->validate(['decision_note' => ['nullable', 'string', 'max:255']]);

        $changeRequest->update([
            'status'        => ScheduleChangeRequest::STATUS_DECLINED,
            'decided_by'    => Auth::id(),
            'decided_at'    => now(),
            'decision_note' => $data['decision_note'] ?? null,
        ]);

        app(ExtensionService::class)->recordDecision($changeRequest->fresh(), Auth::user(), false);
        $this->notifyRequester($manuscript, $changeRequest, false);

        return $request->expectsJson()
            ? response()->json(['declined' => true])
            : back()->with('success', 'Change request declined.');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /** Only the EIC of this manuscript's journal; the rule lives in TimelinePolicy. */
    private function authorizeEic(Manuscript $manuscript): void
    {
        abort_unless(
            Gate::allows('adjustTimeline', $manuscript),
            403,
            'Only the Editor-in-Chief of this journal can change its timeline.'
        );
    }

    private function assertDecidable(Manuscript $manuscript, ScheduleChangeRequest $changeRequest): void
    {
        // A request id from another manuscript is simply not found here.
        abort_unless((int) $changeRequest->manuscript_id === (int) $manuscript->id, 404);

        if ($changeRequest->status !== ScheduleChangeRequest::STATUS_PENDING) {
            abort(422, 'This request has already been decided.');
        }
    }

    /** Validate the {stage} route value plus extra rules. 404 for an unknown stage. */
    private function validateStage(Request $request, string $stage, array $rules): array
    {
        abort_unless(array_key_exists($stage, StageSchedule::STAGES), 404);

        return $request->validate($rules);
    }

    private function validateAdjustment(Request $request, string $stage): array
    {
        return $this->validateStage($request, $stage, [
            'duration'   => ['nullable', 'integer', 'min:' . TimelineScheduler::MIN_DURATION, 'max:' . TimelineScheduler::MAX_DURATION, 'required_without:end_date'],
            'end_date'   => ['nullable', 'date', 'required_without:duration'],
            'reason'     => ['nullable', 'string', 'max:255'],
            'resolution' => ['nullable', Rule::in($this->resolutions())],
        ]);
    }

    private function resolutions(): array
    {
        return [TimelineScheduler::RESOLUTION_UNLOCK_AND_SHIFT, TimelineScheduler::RESOLUTION_KEEP_LOCKED];
    }

    private function date(?string $value): ?CarbonImmutable
    {
        return $value ? CarbonImmutable::parse($value) : null;
    }

    /**
     * Run a scheduler call and shape the outcome.
     *  - rule break (ScheduleException)  -> 422 with the message
     *  - locked-stage conflict, no choice -> 409 with the preview, nothing saved
     *  - otherwise                        -> 200 / redirect with success
     */
    private function run(Request $request, string $successMessage, callable $action): JsonResponse|RedirectResponse
    {
        try {
            $result = $action();
        } catch (ScheduleException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withErrors(['schedule' => $e->getMessage()]);
        }

        if ($result instanceof ScheduleResult && $result->needsResolution) {
            return $request->expectsJson()
                ? response()->json(['message' => 'A locked stage is in the way. Choose how to resolve it.'] + $result->toArray(), 409)
                : back()->with('schedule_conflict', $result->toArray())->withInput();
        }

        return $request->expectsJson()
            ? response()->json(['message' => $successMessage] + ($result instanceof ScheduleResult ? $result->toArray() : []))
            : back()->with('success', $successMessage);
    }

    private function notifyRequester(Manuscript $manuscript, ScheduleChangeRequest $changeRequest, bool $approved): void
    {
        $requester = $changeRequest->requester;

        if (! $requester) {
            return;
        }

        $label = ucwords(str_replace('_', ' ', $changeRequest->stage));
        $note  = $changeRequest->decision_note ? " Note: {$changeRequest->decision_note}" : '';

        $url = match (true) {
            $requester->hasRole('editor')                                 => route('editor.manuscripts.stage', $manuscript),
            $requester->hasAnyRole(['twg_coordinator', 'twg_member'])     => route('twg.manuscripts.stage', $manuscript),
            default                                                       => route('publication-director.dashboard'),
        };

        $requester->notify(new ManuscriptNotification(
            "Your schedule change request for {$label} on manuscript {$manuscript->reference_no} "
                . "({$changeRequest->proposed_duration} days) was " . ($approved ? 'approved.' : 'declined.') . $note,
            $url
        ));
    }
}
