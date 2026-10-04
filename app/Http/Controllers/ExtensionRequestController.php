<?php

namespace App\Http\Controllers;

use App\Models\Manuscript;
use App\Models\StageSchedule;
use App\Services\Monitoring\ExtensionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Authors (Revision) and reviewers (Peer Review) ask the EIC for more time.
 * Creating a request changes nothing; the EIC decides through the existing
 * eic.manuscripts.timeline.requests.* routes.
 */
class ExtensionRequestController extends Controller
{
    public function store(Request $request, Manuscript $manuscript, ExtensionService $extensions): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'stage'  => ['required', 'string'],
            'days'   => ['required', 'integer', 'min:1', 'max:' . ExtensionService::MAX_EXTENSION_DAYS],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $user  = Auth::user();
        $stage = $data['stage'];

        abort_unless(array_key_exists($stage, StageSchedule::STAGES), 404);
        abort_unless(
            in_array($stage, $extensions->stagesFor($user, $manuscript), true),
            403,
            'You can only request an extension for a stage you work on.'
        );

        $changeRequest = $extensions->request($user, $manuscript, $stage, (int) $data['days'], $data['reason']);

        return $request->expectsJson()
            ? response()->json(['message' => 'Extension request sent to the EIC.', 'id' => $changeRequest->id], 201)
            : back()->with('success', 'Extension request sent to the EIC.');
    }
}
