<?php

namespace App\Http\Controllers;

use App\Models\Manuscript;
use App\Models\ScheduleChangeRequest;
use App\Models\StageSchedule;
use App\Notifications\ManuscriptNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Phase 6: editors, TWG coordinators and publication directors ask the EIC
 * to change a stage's scheduled duration. Creating a request changes
 * nothing; only the EIC's approval (Eic\TimelineController) does.
 */
class ScheduleChangeRequestController extends Controller
{
    public function store(Request $request, Manuscript $manuscript): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'stage'             => ['required', 'string'],
            'proposed_duration' => ['required', 'integer', 'min:1', 'max:365'],
            'reason'            => ['required', 'string', 'max:255'],
        ]);

        $user  = Auth::user();
        $stage = $data['stage'];

        abort_unless(array_key_exists($stage, StageSchedule::STAGES), 404);
        abort_unless(
            in_array($stage, ScheduleChangeRequest::stagesRequestableBy($user, $manuscript), true),
            403,
            'You can only request changes for stages you work on.'
        );

        $changeRequest = DB::transaction(function () use ($manuscript, $stage, $data, $user) {
            $row = StageSchedule::where('manuscript_id', $manuscript->id)->where('stage', $stage)->lockForUpdate()->first();

            if (! $row) {
                $this->reject('stage', 'This manuscript has no schedule yet.');
            }
            if ($row->isCompleted() || $row->is_skipped) {
                $this->reject('stage', 'This stage is already ' . ($row->is_skipped ? 'skipped' : 'completed') . '.');
            }
            if ((int) $data['proposed_duration'] === (int) $row->scheduled_duration) {
                $this->reject('proposed_duration', 'The schedule already uses ' . $row->scheduled_duration . ' days.');
            }
            // One pending request per stage (not a DB constraint; see the Phase 1 migration).
            if (ScheduleChangeRequest::where('manuscript_id', $manuscript->id)->where('stage', $stage)->pending()->exists()) {
                $this->reject('stage', 'A change request for this stage is already waiting for the EIC.');
            }

            return ScheduleChangeRequest::create([
                'manuscript_id'     => $manuscript->id,
                'stage'             => $stage,
                'requested_by'      => $user->id,
                'proposed_duration' => (int) $data['proposed_duration'],
                'reason'            => $data['reason'],
                'status'            => ScheduleChangeRequest::STATUS_PENDING,
            ]);
        });

        $this->notifyEic($manuscript, $changeRequest, $user->first_name . ' ' . $user->last_name);

        return $request->expectsJson()
            ? response()->json(['message' => 'Change request sent to the EIC.', 'id' => $changeRequest->id], 201)
            : back()->with('success', 'Change request sent to the EIC.');
    }

    private function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function notifyEic(Manuscript $manuscript, ScheduleChangeRequest $changeRequest, string $requesterName): void
    {
        $eic = $manuscript->journal?->eic;

        if (! $eic) {
            return;
        }

        $label = ucwords(str_replace('_', ' ', $changeRequest->stage));

        $eic->notify(new ManuscriptNotification(
            "{$requesterName} asked to change {$label} to {$changeRequest->proposed_duration} days on manuscript {$manuscript->reference_no}: {$changeRequest->reason}",
            route('eic.manuscripts.stage', $manuscript)
        ));
    }
}
