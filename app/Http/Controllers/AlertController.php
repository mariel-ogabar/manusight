<?php

namespace App\Http\Controllers;

use App\Models\ScheduleAlertRecipient;
use App\Services\Alerts\AlertEngine;
use App\Services\Alerts\AlertService;
use App\Services\Alerts\AlertStillActive;
use Illuminate\Http\Request;

/**
 * Per-recipient alert lifecycle. A user can only act on their OWN recipient
 * row; closing an alert for everyone is the monitor's job (auto-resolve).
 */
class AlertController extends Controller
{
    public function __construct(private AlertService $alerts)
    {
    }

    public function read(Request $request, ScheduleAlertRecipient $recipient)
    {
        $this->authorizeOwn($request, $recipient);
        $this->alerts->markRead($recipient);

        return $this->respond($request, $recipient);
    }

    public function acknowledge(Request $request, ScheduleAlertRecipient $recipient)
    {
        $this->authorizeOwn($request, $recipient);
        $this->alerts->acknowledge($recipient, $request->user());

        return $this->respond($request, $recipient);
    }

    public function resolve(Request $request, ScheduleAlertRecipient $recipient, AlertEngine $engine)
    {
        $this->authorizeOwn($request, $recipient);

        try {
            $this->alerts->resolveForRecipient($recipient, $request->user(), $engine);
        } catch (AlertStillActive $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : abort(422, $e->getMessage());
        }

        return $this->respond($request, $recipient);
    }

    private function authorizeOwn(Request $request, ScheduleAlertRecipient $recipient): void
    {
        abort_unless($recipient->user_id === $request->user()->id, 403);
    }

    private function respond(Request $request, ScheduleAlertRecipient $recipient)
    {
        $recipient->refresh();

        return $request->expectsJson()
            ? response()->json(['id' => $recipient->id, 'state' => $recipient->state->value])
            : back();
    }
}
