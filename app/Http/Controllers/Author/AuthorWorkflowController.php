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
    public function show(Manuscript $manuscript, $stage = null)
    {
        if ($manuscript->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        // Suriin kung aprubado na ba ang initial assessment para sa agreement stage
        $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
        $isApproved = $latestEicFeedback && $latestEicFeedback->recommendation === 'approve' && $manuscript->stage === 'initial_assessment';

        // Kung walang stage sa URL, alamin kung nasaan ang aktwal na sub-step
        if (!$stage) {
            $defaultStage = $isApproved ? 'agreement_confirmation' : $manuscript->stage;
            return redirect()->route('author.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $defaultStage]);
        }

        // Pahintulutan ang parehong sub-steps sa ilalim ng initial_assessment database stage
        $stagesOrder = [
            'submission' => 1,
            'initial_assessment' => 2,
            'agreement_confirmation' => 2, // Magkapareho ng timbang sa database stage
            'peer_review' => 3,
            'revision' => 4,
            'production' => 5,
            'publication' => 6,
        ];

        // I-map ang sub-step pabalik sa database weight check
        $checkStage = in_array($stage, ['agreement_confirmation']) ? 'initial_assessment' : $stage;

        $currentStageWeight = $stagesOrder[$manuscript->stage] ?? 1;
        $requestedStageWeight = $stagesOrder[$checkStage] ?? 99;

        if ($requestedStageWeight > $currentStageWeight) {
            return redirect()->route('author.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $manuscript->stage]);
        }

        $manuscript->load(['journal', 'files', 'feedbacks']);

        // MAPPING NG MGA VIEWS
        if ($stage === 'initial_assessment') {
            $viewName = "author.workflow.initial-assessment";
        } elseif ($stage === 'agreement_confirmation') {
            $viewName = "author.workflow.agreement"; // Dito didiretso ang view file
        } elseif ($stage === 'peer_review') {
            $viewName = "author.workflow.peer-review";
        } else {
            $viewName = "author.workflow.{$stage}";
        }
        
        if (!view()->exists($viewName)) {
            $viewName = "author.workflow.initial-assessment";
        }

        // IPASA ANG $stage SA VIEW PARA BASAHIN NG TRACKER
        return view($viewName, compact('manuscript', 'stage'));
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

        $eics = User::whereHas('role', function ($query) {
            $query->where('role_name', 'eic');
        })->get();

        foreach ($eics as $eic) {
            $eic->notify(new ManuscriptNotification(
                "Agreement Confirmed: Author agreed to terms for ({$manuscript->reference_no}). Moved to Editor Assignment.",
                route('eic.manuscripts.stage', [$manuscript, $manuscript->stage])
            ));
        }

        return redirect()->route('author.manuscripts.stage', [
            'manuscript' => $manuscript->id, 
            'stage' => 'peer_review'
        ])->with('success', 'Agreement confirmed successfully.');
    }
}