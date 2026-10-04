<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use App\Models\Manuscript;
use App\Models\ScheduleAlertRecipient;
use App\Models\User;
use App\Services\Alerts\AlertService;

class NotificationController extends Controller
{
    public function index()
    {
        /** @var User $user */
        $user = Auth::user();
        $notifications = $user->notifications()->paginate(10);

        return view('notifications.index', compact('notifications'));
    }

    public function markAllAsRead()
    {
        /** @var User $user */
        Auth::user()->unreadNotifications->markAsRead();
        $this->markAlertsRead(null);
        return back();
    }

    public function readAndRedirect($id)
    {
        /** @var User $user */
        $notification = Auth::user()->notifications()->findOrFail($id);
        $notification->markAsRead();
        // Opening an alert notification marks the alert as read for this user.
        $this->markAlertsRead($notification->data['alert_id'] ?? null);

        $url = $notification->data['url'] ?? route('dashboard');
        $user = Auth::user();

        // 1. Kung ang URL ay may direktang ruta na para sa reviewer (galing sa bagong notification)
        if (str_contains($url, 'reviewer/manuscripts')) {
            return redirect($url);
        }

        // 2. Kung naglalaman ng manuscript ID, alamin kung anong role ang nag-click para sa tamang redirection
        if (preg_match('/manuscripts\/([0-9]+)/', $url, $matches)) {
            $manuscriptId = $matches[1];
            $manuscript = Manuscript::with('feedbacks')->find($manuscriptId);

            if ($manuscript) {
                $dbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');

                // Pagsusuri sa mga Roles
                    $isEic = $user->hasRole('eic');
                    $isReviewer = $user->hasRole('reviewer');
                    $isEditor = $user->hasRole('editor');
                    $isTwg = $user->hasAnyRole(['twg_coordinator', 'twg_member']);
                // A. Redirection para sa EIC
                if ($isEic) {
                    $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
                    $isApproved = $latestEicFeedback && $latestEicFeedback->recommendation === 'approve';

                    if ($dbStage === 'initial_assessment') {
                        $targetStage = $isApproved ? 'agreement_confirmation' : 'initial_assessment';
                    } elseif ($dbStage === 'peer_review') {
                        $targetStage = 'editor_assignment';
                    } else {
                        $targetStage = $dbStage;
                    }

                    return redirect()->route('eic.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $targetStage]);
                } 
                
                // B. Redirection para sa Reviewer
                if ($isReviewer) {
                    return redirect()->route('reviewer.manuscripts.show', ['manuscript' => $manuscript->id]);
                }

                // C. Redirection para sa Section Editor
                if ($isEditor) {
                    return redirect()->route('editor.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => 'reviewer-assignment']);
                }

                // D. Redirection para sa TWG Coordinator
                if ($isTwg) {
                    // $dbStage is the manuscript's overall stage ('production'), which is
                    // not a TWG workflow stage. Honour the stage in the notification URL
                    // (e.g. .../workflow/typesetting_layout_review); otherwise use the
                    // manuscript's current production stage.
                    $twgStages = array_keys(\App\Http\Controllers\Twg\TwgController::STAGES);
                    $urlStage = preg_match('#/workflow/([a-z_]+)#', $url, $sm) ? $sm[1] : null;
                    $twgStage = in_array($urlStage, $twgStages, true)
                        ? $urlStage
                        : (in_array($manuscript->production_stage, $twgStages, true) ? $manuscript->production_stage : 'twg_role_assignment');

                    return redirect()->route('twg.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $twgStage]);
                }

                // E. Default para sa Author
                $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
                $isApproved = $latestEicFeedback && $latestEicFeedback->recommendation === 'approve' && $dbStage === 'initial_assessment';

                $targetStage = $isApproved ? 'agreement_confirmation' : $dbStage;

                return redirect()->route('author.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $targetStage]);
            }
        }

        // Fallback kung walang manuscript ID na nakita
        return redirect($url);
    }

    /** Mark the user's unread alert rows as read (one alert, or all when $alertId is null). */
    private function markAlertsRead(?int $alertId): void
    {
        ScheduleAlertRecipient::where('user_id', Auth::id())
            ->where('state', 'unread')
            ->when($alertId, fn ($q) => $q->where('alert_id', $alertId))
            ->get()
            ->each(fn ($row) => app(AlertService::class)->markRead($row));
    }
}
