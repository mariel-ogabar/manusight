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
        // internally we route that to whichever production sub-stage the
        // manuscript is actually at (same effective-stage mapping as
        // production-tabs.blade.php and the sub-stage weight gate below) —
        // NOT always Copyediting Review, which used to strand the Author
        // back at Copyediting even after moving on to Typesetting, Final
        // Proof, or Ready for Publication.
        $effectiveProductionStage = $manuscript->production_stage === 'ready_for_publication'
            ? 'final_proof_generation'
            : ($manuscript->production_stage ?? 'copyediting_review');

        if ($stage === 'production') {
            $stage = $effectiveProductionStage;
        }

        $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
        $isApproved = $latestEicFeedback && $latestEicFeedback->recommendation === 'approve' && $manuscript->stage === 'initial_assessment';

        if (!$stage) {
            $defaultStage = $isApproved ? 'agreement_confirmation' : $manuscript->stage;
            
            // Kung revision ang nasa database, peer_review ang i-load sa URL para sa iisang blade
            if ($defaultStage === 'revision') {
                $defaultStage = 'peer_review';
            }

            // Kung production ang nasa database, i-load ang aktwal na
            // production sub-stage kung nasaan na ang manuscript (hindi na
            // laging copyediting_review — tingnan ang comment sa itaas).
            if ($defaultStage === 'production') {
                $defaultStage = $effectiveProductionStage;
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
            'typesetting_layout_review' => 5,
            'final_proof_generation' => 5,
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

        // Within Production, the three sub-stages (Copyediting, Typesetting,
        // Final Proof) all share the same top-level weight above, so gate
        // them against each other separately here — same idea as the
        // production-tabs component's lock logic, keyed off production_stage
        // instead of the top-level manuscript stage.
        $productionSubstageOrder = [
            'copyediting_review'        => 1,
            'typesetting_layout_review' => 2,
            'final_proof_generation'    => 3,
        ];

        if ($manuscript->stage === 'production' && array_key_exists($stage, $productionSubstageOrder)) {
            $effectiveProductionStage = $manuscript->production_stage === 'ready_for_publication'
                ? 'final_proof_generation'
                : ($manuscript->production_stage ?? 'copyediting_review');

            $maxProductionWeight = $productionSubstageOrder[$effectiveProductionStage] ?? 1;
            $requestedProductionWeight = $productionSubstageOrder[$stage];

            if ($requestedProductionWeight > $maxProductionWeight) {
                return redirect()
                    ->route('author.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $effectiveProductionStage])
                    ->with('error', 'That part of production hasn\'t been reached yet.');
            }
        }

        $manuscript->load(['journal', 'files', 'feedbacks', 'reviews', 'mlPredictions', 'stageSchedules']);

        $revisionFiles = \App\Models\ManuscriptFile::where('manuscript_id', $manuscript->id)
            ->where(function($query) use ($manuscript) {
                $query->where('version', '>', 1)
                      ->orWhere('created_at', '>', $manuscript->created_at);
            })
            ->when($stage === 'initial_assessment', function($query) {
                $query->where(function($q) {
                    $q->whereNull('round_assigned')->orWhere('round_assigned', 0);
                });
            }, function($query) use ($round) {
                $query->where('round_assigned', $round)
                      ->where('is_selected', false);
            })
            ->orderByDesc('created_at')
            ->get();

        $authorFeedbacks = $manuscript->feedbacks
            ->where('role_type', 'author')
            ->sortByDesc('created_at');

        $groupedRevisionFiles = $revisionFiles->groupBy(function($file) {
            return $file->created_at->format('Y-m-d H:i');
        });
            
        // MAPPING NG MGA VIEWS (Iisang blade para sa pareho)
        if ($stage === 'initial_assessment') {
            $viewName = "author.workflow.initial-assessment";
        } elseif ($stage === 'agreement_confirmation') {
            $viewName = "author.workflow.agreement"; 
        } elseif ($stage === 'peer_review' || $stage === 'revision') {
            $viewName = "author.workflow.peer-review";
        } elseif ($stage === 'copyediting_review') {
            $viewName = "author.workflow.copyediting-review";
        } elseif ($stage === 'typesetting_layout_review') {
            $viewName = "author.workflow.typesetting-layout-review";
        } elseif ($stage === 'final_proof_generation') {
            $viewName = "author.workflow.final-proof-review";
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
            $copyeditingSubstage = $manuscript->copyediting_substage ?? 'awaiting_copyeditor';

            // Don't expose the copyedited file to the Author until the
            // TWG Coordinator has actually forwarded it. Before that
            // (awaiting_copyeditor / in_review) the file may still be
            // the Copyeditor's unreviewed working draft, or the
            // Coordinator's own working file — not yet cleared to show
            // the Author.
            $copyeditedFile = in_array($copyeditingSubstage, [
                'pending_author',
                'author_responded',
                'approved',
                'completed',
            ], true)
                ? $manuscript->getLatestFile('copyedited')
                : null;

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

            // The TWG Coordinator's note when they approved copyediting —
            // most relevant when it overrode an earlier "needs revision"
            // from the Author, so they can see why it moved forward
            // without a second look from them.
            $copyeditingApprovalNote = $manuscript->feedbacks
                ->where('role_type', 'twg')
                ->where('stage', 'copyediting_review')
                ->where('recommendation', 'approve')
                ->sortByDesc('created_at')
                ->first();
        }

        // Extra data para sa Typesetting & Layout Review stage lamang.
        // Read-only for the Author — layout isn't their call (same note
        // as TwgController::submitTypesettingReview) — so this is just
        // enough to show status and the file once it exists.
        $typesetFile = null;
        $typesettingSubstage = null;
        $typesettingApprovalNote = null;

        if ($stage === 'typesetting_layout_review') {
            $typesetFile = $manuscript->getLatestFile('typeset');
            $typesettingSubstage = $manuscript->typesetting_substage;

            // The TWG Coordinator's note when they approved typesetting,
            // if they left one.
            $typesettingApprovalNote = $manuscript->feedbacks
                ->where('role_type', 'twg')
                ->where('stage', 'typesetting_review')
                ->where('recommendation', 'approve')
                ->sortByDesc('created_at')
                ->first();
        }

        // Extra data para sa Final Proof Generation stage lamang.
        $finalProofFile = null;
        $finalProofSubstage = null;
        $finalProofNote = null;
        $finalProofHistory = collect();

        if ($stage === 'final_proof_generation') {
            $finalProofFile = $manuscript->getLatestFile('final_proof');
            $finalProofSubstage = $manuscript->final_proof_substage;

            // Note the TWG Coordinator left when generating/re-generating
            // the proof.
            $finalProofNote = $manuscript->feedbacks
                ->where('role_type', 'twg')
                ->where('stage', 'final_proof_generation')
                ->where('recommendation', 'generated')
                ->sortByDesc('created_at')
                ->first();

            // The Author's own past responses (approve / needs correction).
            $finalProofHistory = $manuscript->feedbacks
                ->where('role_type', 'author')
                ->where('stage', 'final_proof_generation')
                ->sortByDesc('created_at')
                ->values();
        }

        $copyeditingApprovalNote = $copyeditingApprovalNote ?? null;

        return view($viewName, compact(
            'manuscript',
            'stage',
            'round',
            'currentRound',
            'revisionFiles',
            'groupedRevisionFiles',
            'authorFeedbacks',
            'copyeditedFile',
            'copyeditingSubstage',
            'forwardFeedback',
            'authorFeedbackHistory',
            'copyeditingApprovalNote',
            'typesetFile',
            'typesettingSubstage',
            'typesettingApprovalNote',
            'finalProofFile',
            'finalProofSubstage',
            'finalProofNote',
            'finalProofHistory'
        ));
    }

    /**
     * Author's decision on the copyedited manuscript forwarded to
     * them by the TWG Coordinator: approve it, or flag it as
     * needing further revision. Either way this hands the manuscript
     * back to the TWG Coordinator (pending_author -> author_responded)
     * for their final review/approval — the Coordinator sees the
     * Author's comment and only then forwards it on to Typesetting.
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
        ], [
            'decision.required' => 'Please select a decision.',
            'remarks.max' => 'Remarks cannot exceed 2000 characters.',
        ]);

        $isApproval = $request->decision === 'approve';

        $manuscript->feedbacks()->create([
            'user_id'        => Auth::id(),
            'role_type'      => 'author',
            'stage'          => 'copyediting_review',
            'remarks'        => $request->remarks,
            'recommendation' => $isApproval ? 'author_approved' : 'author_needs_revision',
        ]);

        // Either decision hands the manuscript back to the TWG
        // Coordinator rather than advancing it directly — the
        // Coordinator needs to see the Author's comment first, and
        // only the Coordinator's own "Approve" action (in
        // TwgController::submitCopyeditingReview) forwards it on to
        // Typesetting & Layout Review.
        $manuscript->update([
            'copyediting_substage' => 'author_responded',
        ]);

        if ($manuscript->journal && $manuscript->journal->twgCoordinator) {
            $notificationMessage = $isApproval
                ? "Author approved the copyedited manuscript ({$manuscript->reference_no}). Please review their comment and forward it to Typesetting."
                : "Author requested revisions on manuscript ({$manuscript->reference_no}). Please review their feedback.";

            $manuscript->journal->twgCoordinator->notify(new ManuscriptNotification(
                $notificationMessage,
                route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
            ));
        }

        $successMessage = $isApproval
            ? 'Your approval has been sent to the TWG Coordinator for final review.'
            : 'Your revision request has been sent to the TWG Coordinator.';

        return redirect()
            ->route('author.manuscripts.stage', [$manuscript, 'copyediting_review'])
            ->with('success', $successMessage);
    }

    /**
     * Author's decision on the final proof generated by the TWG
     * Coordinator: approve it (moves the manuscript straight to Ready
     * for Publication — no second Coordinator sign-off needed, same
     * pattern as Copyediting Review approval), or flag it as needing
     * correction (loops back to the Coordinator to re-upload).
     *
     * Intentionally scoped to typos/formatting, not content — that
     * door closed at Copyediting Review.
     */
    public function submitFinalProofReview(Request $request, Manuscript $manuscript)
    {
        if ($manuscript->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $currentSubstage = $manuscript->final_proof_substage;

        if ($currentSubstage !== 'pending_author_review') {
            $message = match(true) {
                $currentSubstage === 'needs_correction' =>
                    'You already requested corrections on this proof. We\'ll notify you once a corrected version is ready.',
                $manuscript->production_stage === 'ready_for_publication' =>
                    'You have already approved the final proof for this manuscript. It is now ready for publication.',
                default =>
                    'This manuscript is not currently awaiting your review.',
            };

            return redirect()
                ->route('author.manuscripts.stage', [$manuscript, 'final_proof_generation'])
                ->with('error', $message);
        }

        $request->validate([
            'decision' => 'required|in:approve,needs_correction',
            'remarks'  => 'nullable|string|max:2000',
        ]);

        $isApproval = $request->decision === 'approve';

        if (!$isApproval && !$request->filled('remarks')) {
            return back()
                ->withErrors(['remarks' => 'Please describe what needs to be corrected.'])
                ->withInput();
        }

        $manuscript->feedbacks()->create([
            'user_id'        => Auth::id(),
            'role_type'      => 'author',
            'stage'          => 'final_proof_generation',
            'remarks'        => $request->remarks,
            'recommendation' => $isApproval ? 'author_approved' : 'author_needs_correction',
        ]);

        if ($isApproval) {
            $manuscript->update([
                'final_proof_substage' => 'completed',
                'production_stage'     => 'ready_for_publication',
            ]);

            // Kalkulahin at i-save ang actual production days para sa ML dataset
            // Production runs from endorsement (production_started_at) to this approval.
            // Manuscripts that entered production before that column existed keep the
            // old created_at-based measurement.
            $productionStart = $manuscript->production_started_at ?? $manuscript->created_at;
            $actualDays = round($productionStart->diffInDays(now(), true), 2);

            // Publication starts at final-proof approval.
            $manuscript->update([
                'production_completed_at' => now(),
                'publication_started_at'  => $manuscript->publication_started_at ?? now(),
            ]);
            
            $manuscript->update([
                'actual_production_days' => $actualDays,
            ]);

            \App\Models\MlPrediction::where('manuscript_id', $manuscript->id)
                ->where('stage', 'production')
                ->latest()
                ->first()
                ?->update(['actual_days' => $actualDays]);

            rescue(function () use ($manuscript, $actualDays) {
                $scheduler = app(\App\Services\TimelineScheduler::class);
                $scheduler->markCompleted($manuscript, 'production', now(), (float) $actualDays);
                $scheduler->markStarted($manuscript, 'publication');
            });

            if ($manuscript->journal && $manuscript->journal->twgCoordinator) {
                $manuscript->journal->twgCoordinator->notify(new ManuscriptNotification(
                    "Author approved the final proof for manuscript ({$manuscript->reference_no}). It is now ready for publication.",
                    route('twg.manuscripts.stage', [$manuscript, 'ready_for_publication'])
                ));
            }

            // No flash message here on purpose — the status banner on
            // the page already says the manuscript is ready for
            // publication, so a flash would just duplicate it.
            return redirect()
                ->route('author.manuscripts.stage', [$manuscript, 'final_proof_generation']);
        }

        $manuscript->update([
            'final_proof_substage' => 'needs_correction',
        ]);

        if ($manuscript->journal && $manuscript->journal->twgCoordinator) {
            $manuscript->journal->twgCoordinator->notify(new ManuscriptNotification(
                "Author requested corrections on the final proof for manuscript ({$manuscript->reference_no}).",
                route('twg.manuscripts.stage', [$manuscript, 'final_proof_generation'])
            ));
        }

        return redirect()
            ->route('author.manuscripts.stage', [$manuscript, 'final_proof_generation'])
            ->with('success', 'Your correction request has been sent to the TWG Coordinator.');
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
            'license'     => 'required|in:CC BY 4.0,CC BY-NC 4.0,CC BY-NC-ND 4.0,CC BY-SA 4.0,All Rights Reserved',
        ], [
            'agree_terms.accepted' => 'You must agree to the terms and conditions to proceed.',
            'license.required'     => 'Please select a license for your manuscript.',
        ]);

        $manuscript->update([
            'stage'                  => 'peer_review',
            'license'                => $request->license,
            'agreement_confirmed_at' => now(),
        ]);

        rescue(fn () => app(\App\Services\Monitoring\StageMonitor::class)->refreshSafely($manuscript));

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