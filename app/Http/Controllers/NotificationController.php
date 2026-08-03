<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Manuscript;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = Auth::user()->notifications()->paginate(10);

        return view('notifications.index', compact('notifications'));
    }

    public function markAllAsRead()
    {
        Auth::user()->unreadNotifications->markAsRead();
        return back();
    }

    public function readAndRedirect($id)
    {
        $notification = Auth::user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $url = $notification->data['url'] ?? route('dashboard');

        // Hinahanap ang Manuscript ID sa loob ng URL nung notification
        if (preg_match('/manuscripts\/([0-9]+)/', $url, $matches)) {
            $manuscriptId = $matches[1];
            $manuscript = Manuscript::with('feedbacks')->find($manuscriptId);

            if ($manuscript) {
                // Kinukuha ang pinakabagong live stage sa database ngayon
                $dbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');
                $user = Auth::user();

                // Sinusuri kung ang nag-click ay EIC/Admin o Author para sa tamang ruta
                $isEic = method_exists($user, 'hasRole') && $user->hasRole('eic') 
                         || (isset($user->role) && (is_string($user->role) ? $user->role === 'eic' : ($user->role->role_name ?? '') === 'eic'))
                         || (isset($user->role_id) && $user->role_id == 1);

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
                } else {
                    $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
                    $isApproved = $latestEicFeedback && $latestEicFeedback->recommendation === 'approve' && $dbStage === 'initial_assessment';

                    $targetStage = $isApproved ? 'agreement_confirmation' : $dbStage;

                    return redirect()->route('author.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $targetStage]);
                }
            }
        }

        // Fallback kung walang manuscript ID na nakita
        return redirect($url);
    }
}