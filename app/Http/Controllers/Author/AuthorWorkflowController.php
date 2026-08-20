<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Models\Manuscript;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Notifications\ManuscriptNotification;
use App\Models\User;

class AuthorWorkflowController extends Controller
{
    public function show(Manuscript $manuscript, $stage = null, $round = null)
    {
        if ($manuscript->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
        $isApproved = $latestEicFeedback && $latestEicFeedback->recommendation === 'approve' && $manuscript->stage === 'initial_assessment';

        if (!$stage) {
            $defaultStage = $isApproved ? 'agreement_confirmation' : $manuscript->stage;
            
            // Kung revision ang nasa database, peer_review ang i-load sa URL para sa iisang blade
            if ($defaultStage === 'revision') {
                $defaultStage = 'peer_review';
            }

            return redirect()->route('author.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $defaultStage]);
        }

        $currentRound = $manuscript->current_round ?? 1;
        $round = $round ? (int)$round : $currentRound;

        $stagesOrder = [
            'submission' => 1,
            'initial_assessment' => 2,
            'agreement_confirmation' => 2,
            'peer_review' => 3,
            'revision' => 3, 
            'production' => 5,
            'publication' => 6,
        ];

        $checkStage = in_array($stage, ['agreement_confirmation']) ? 'initial_assessment' : $stage;

        $dbStageNormalized = in_array($manuscript->stage, ['revision', 'peer_review', 'editor_assignment']) ? 'peer_review' : $manuscript->stage;

        $currentStageWeight = $stagesOrder[$dbStageNormalized] ?? 1;
        $requestedStageWeight = $stagesOrder[$checkStage] ?? 99;

        if ($requestedStageWeight > $currentStageWeight) {
            $fallbackStage = in_array($manuscript->stage, ['revision', 'peer_review', 'editor_assignment']) ? 'peer_review' : $manuscript->stage;
            return redirect()->route('author.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $fallbackStage]);
        }

        $manuscript->load(['journal', 'files', 'feedbacks', 'reviews']);

        // 🟢 MALINIS NA FILTERS BASE SA STAGE AT ROUND LAMANG
       $revisionFiles = \App\Models\ManuscriptFile::where('manuscript_id', $manuscript->id)
            ->where('version', '>', 1)
            ->when($stage === 'initial_assessment', function($query) {
                $query->where(function($q) {
                    $q->whereNull('round_assigned')->orWhere('round_assigned', 0);
                });
            }, function($query) use ($round) {
                // 🟢 STRICT FILTER: Ang lumalabas lang ay ang file na eksaktong naka-assign sa round na ito
                // at hindi kasali ang active review file sa itaas.
                $query->where('round_assigned', $round)
                      ->where('is_selected', false);
            })
            ->orderByDesc('created_at')
            ->get();
            
        // MAPPING NG MGA VIEWS (Iisang blade para sa pareho)
        if ($stage === 'initial_assessment') {
            $viewName = "author.workflow.initial-assessment";
        } elseif ($stage === 'agreement_confirmation') {
            $viewName = "author.workflow.agreement"; 
        } elseif ($stage === 'peer_review' || $stage === 'revision') {
            $viewName = "author.workflow.peer-review";
        } else {
            $viewName = "author.workflow.{$stage}";
        }
        
        if (!view()->exists($viewName)) {
            $viewName = "author.workflow.initial-assessment";
        }

        return view($viewName, compact('manuscript', 'stage', 'round', 'currentRound', 'revisionFiles'));
    }

    public function storeAgreement(Request $request, Manuscript $manuscript)
    {
        $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
        $isApproved = $latestEicFeedback && $latestEicFeedback->recommendation === 'approve';

        if ($manuscript->user_id !== Auth::id() || $manuscript->stage !== 'initial_assessment' || !$isApproved) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'agree_terms' => 'required|accepted',
        ], [
            'agree_terms.accepted' => 'You must agree to the terms and conditions to proceed.',
        ]);

        $manuscript->update([
            'stage' => 'peer_review',
        ]);

        $eics = User::role('eic')->get();

        foreach ($eics as $eic) {
            $eic->notify(new ManuscriptNotification(
                "Agreement Confirmed: Author agreed to terms for ({$manuscript->reference_no}). Moved to Editor Assignment.",
                route('eic.manuscripts.stage', $manuscript->id)
            ));
        }

        return redirect()->route('author.manuscripts.stage', [
            'manuscript' => $manuscript->id, 
            'stage' => 'peer_review'
        ])->with('success', 'Agreement confirmed successfully.');
    }
}