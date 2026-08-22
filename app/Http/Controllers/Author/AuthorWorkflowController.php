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

        // The tracker's "Production" step links to stage=production;
        // internally we route that straight to the Copyediting Review
        // view (the only production sub-stage the Author interacts with
        // for now).
        if ($stage === 'production') {
            $stage = 'copyediting_review';
        }

        $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
        $isApproved = $latestEicFeedback && $latestEicFeedback->recommendation === 'approve' && $manuscript->stage === 'initial_assessment';

        if (!$stage) {
            $defaultStage = $isApproved ? 'agreement_confirmation' : $manuscript->stage;
            
            // Kung revision ang nasa database, peer_review ang i-load sa URL para sa iisang blade
            if ($defaultStage === 'revision') {
                $defaultStage = 'peer_review';
            }

            // Kung production ang nasa database, copyediting_review muna
            // ang i-load (production sub-stage view para sa Author).
            if ($defaultStage === 'production') {
                $defaultStage = 'copyediting_review';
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
            'copyediting_review' => 5,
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
        } elseif ($stage === 'copyediting_review') {
            $viewName = "author.workflow.copyediting-review";
        } else {
            $viewName = "author.workflow.{$stage}";
        }
        
        if (!view()->exists($viewName)) {
            $viewName = "author.workflow.initial-assessment";
        }

        // Extra data para sa Copyediting Review stage lamang.
        $copyeditedFile = null;
        $copyeditingSubstage = null;
        $forwardFeedback = null;
        $authorFeedbackHistory = collect();

        if ($stage === 'copyediting_review') {
            $copyeditedFile = $manuscript->getLatestFile('copyedited');
            $copyeditingSubstage = $manuscript->copyediting_substage ?? 'awaiting_copyeditor';

            // Notes the TWG Coordinator left when forwarding to the Author.
            $forwardFeedback = $manuscript->feedbacks
                ->where('role_type', 'twg')
                ->where('stage', 'copyediting_review')
                ->where('recommendation', 'forward_to_author')
                ->sortByDesc('created_at')
                ->first();

            // The Author's own past responses (approve / needs revision).
            $authorFeedbackHistory = $manuscript->feedbacks
                ->where('role_type', 'author')
                ->where('stage', 'copyediting_review')
                ->sortByDesc('created_at')
                ->values();
        }

        return view($viewName, compact(
            'manuscript',
            'stage',
            'round',
            'currentRound',
            'revisionFiles',
            'copyeditedFile',
            'copyeditingSubstage',
            'forwardFeedback',
            'authorFeedbackHistory'
        ));
    }

    /**
     * Author's decision on the copyedited manuscript forwarded to
     * them by the TWG Coordinator: approve it, or flag it as
     * needing further revision. Either way this hands the manuscript
     * back to the TWG Coordinator (pending_author -> author_responded)
     * for their final review/approval.
     */
    public function submitCopyeditingReview(Request $request, Manuscript $manuscript)
    {
        if ($manuscript->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $currentSubstage = $manuscript->copyediting_substage ?? null;

        if ($currentSubstage !== 'pending_author') {
            $message = match(true) {
                $currentSubstage === 'author_responded' =>
                    'You have already submitted your response for this manuscript. It is now with the TWG Coordinator for review.',
                $currentSubstage === 'awaiting_copyeditor' =>
                    'This manuscript has been sent back to the Copyeditor for further revision and is no longer awaiting your response.',
                $currentSubstage === 'in_review' =>
                    'This manuscript is currently under review by the TWG Coordinator and is not yet awaiting your response.',
                in_array($currentSubstage, ['approved', 'completed'], true) =>
                    'This manuscript has already been approved and has moved forward to Typesetting & Layout Review.',
                default =>
                    'This manuscript is not currently awaiting your response.',
            };

            return redirect()
                ->route('author.manuscripts.stage', [$manuscript, 'copyediting_review'])
                ->with('error', $message);
        }

        $request->validate([
            'decision' => 'required|in:approve,needs_revision',
            'remarks'  => 'nullable|string|max:2000',
        ]);

        $isApproval = $request->decision === 'approve';

        $manuscript->feedbacks()->create([
            'user_id'        => Auth::id(),
            'role_type'      => 'author',
            'stage'          => 'copyediting_review',
            'remarks'        => $request->remarks,
            'recommendation' => $isApproval ? 'author_approved' : 'author_needs_revision',
        ]);

        // Author approval is the final sign-off on a file the TWG
        // Coordinator already cleared before forwarding it. Re-routing
        // that back to the Coordinator for a second approval click
        // would just be a rubber stamp, so we skip straight to
        // Typesetting & Layout Review here. "Needs revision" still
        // requires the Coordinator's judgment call (send back to the
        // Copyeditor vs. something else), so that path is unchanged.
        if ($isApproval) {
            $manuscript->update([
                'copyediting_substage' => 'completed',
                'production_stage'     => 'typesetting_layout_review',
                'typesetting_substage' => 'awaiting_typesetter',
            ]);

            if ($manuscript->journal && $manuscript->journal->twgCoordinator) {
                $manuscript->journal->twgCoordinator->notify(new ManuscriptNotification(
                    "Author approved the copyedited manuscript ({$manuscript->reference_no}). It has moved directly to Typesetting & Layout Review.",
                    route('twg.manuscripts.stage', [$manuscript, 'typesetting_layout_review'])
                ));
            }

            if ($manuscript->assignedTypesetter) {
                $manuscript->assignedTypesetter->notify(new ManuscriptNotification(
                    "Manuscript {$manuscript->reference_no} has passed copyediting review and is ready for typesetting and layout review.",
                    route('twg.manuscripts.stage', [$manuscript, 'typesetting_layout_review'])
                ));
            }

            return redirect()
                ->route('author.manuscripts.stage', [$manuscript, 'copyediting_review'])
                ->with('success', 'Thanks for approving! The manuscript has moved on to Typesetting & Layout Review.');
        }

        $manuscript->update([
            'copyediting_substage' => 'author_responded',
        ]);

        if ($manuscript->journal && $manuscript->journal->twgCoordinator) {
            $manuscript->journal->twgCoordinator->notify(new ManuscriptNotification(
                "Author requested revisions on manuscript ({$manuscript->reference_no}). Please review their feedback.",
                route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
            ));
        }

        return redirect()
            ->route('author.manuscripts.stage', [$manuscript, 'copyediting_review'])
            ->with('success', 'Your revision request has been sent to the TWG Coordinator.');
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