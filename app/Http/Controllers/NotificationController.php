<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Manuscript;
use App\Models\User;

class NotificationController extends Controller
{
    public function index()
    {
        /** @var User $user */
        $notifications = Auth::user()->notifications()->paginate(10);

        return view('notifications.index', compact('notifications'));
    }

    public function markAllAsRead()
    {
        /** @var User $user */
        Auth::user()->unreadNotifications->markAsRead();
        return back();
    }

    public function readAndRedirect($id)
    {
        /** @var User $user */
        $notification = Auth::user()->notifications()->findOrFail($id);
        $notification->markAsRead();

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
                $isEic = method_exists($user, 'hasRole') && $user->hasRole('eic') 
                         || (isset($user->role) && (is_string($user->role) ? $user->role === 'eic' : ($user->role->role_name ?? '') === 'eic'))
                         || (isset($user->role_id) && $user->role_id == 1);

                $isReviewer = method_exists($user, 'hasRole') && $user->hasRole('reviewer');
                $isEditor = method_exists($user, 'hasRole') && $user->hasRole('editor');
                $isTwg = method_exists($user, 'hasRole') && $user->hasRole('twg');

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
                    return redirect()->route('twg.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $dbStage]);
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
}