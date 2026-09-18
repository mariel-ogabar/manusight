<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\EditorialFeedback;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Notifications\ManuscriptNotification;
use App\Traits\ConvertsDocumentsToPdf;

class EicDashboardController extends Controller
{
    use ConvertsDocumentsToPdf;
    public function index()
    {
        $manuscripts = Manuscript::with(['user', 'journal'])->latest()->get();

        return view('eic.dashboard', compact('manuscripts'));
    }

    public function show(Manuscript $manuscript, $stage = null, $round = null)
    {
        $dbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');

        $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
        $isApproved = $latestEicFeedback && $latestEicFeedback->recommendation === 'approve';

        if (!$stage) {
            if ($dbStage === 'initial_assessment') {
                $targetStage = $isApproved ? 'agreement_confirmation' : 'initial_assessment';
            }
            elseif (in_array($dbStage, ['twg_endorsement', 'production', 'publication'], true)) {
                // Checked BEFORE the assigned_editor_id branch below on purpose:
                // assigned_editor_id is set once during Editor Assignment and never
                // cleared afterward, so if this check came after that one (as it used
                // to), every manuscript that ever had an editor — i.e. virtually all
                // of them by the time they reach these stages — would always match
                // that branch first and get forced back to final_editorial_decision,
                // even from TWG Endorsement, Production, or Publication.
                $targetStage = $dbStage;
            }
            elseif ($manuscript->assigned_editor_id) {
                $targetStage = 'final_editorial_decision';
            }
            elseif ($dbStage === 'peer_review') {
                $targetStage = 'editor_assignment';
            } else {
                $targetStage = $dbStage;
            }

            return redirect()->route('eic.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $targetStage]);
        }
        
        $manuscript->load(['journal', 'files', 'feedbacks', 'assignedEditor', 'reviews.reviewer', 'publicationIssue', 'mlPredictions']);

        $currentRound = $manuscript->current_round ?? 1;
        $round = $round ? (int)$round : $currentRound;

        $editorFeedbacks = DB::table('editorial_feedbacks')
            ->where('manuscript_id', $manuscript->id)
            ->where('role_type', 'editor')
            ->whereIn('stage', ['editor_recommendation', 'revision_recommendation'])
            ->orderBy('created_at', 'desc')
            ->get();

        $latestEditorFeedback = $editorFeedbacks->first();
        $manuscript->editor_recommendation = $latestEditorFeedback->recommendation ?? null;
        $manuscript->editor_comments = $latestEditorFeedback->remarks ?? null;

        $viewName = match ($stage) {
            'initial_assessment'       => 'eic.workflow.initial-assessment',
            'agreement_confirmation'   => 'eic.workflow.agreement',
            'editor_assignment'        => 'eic.workflow.editor-assignment',
            'peer_review', 
            'revision',
            'final_editorial_decision' => 'eic.workflow.final-editorial-decision',
            'twg_endorsement'          => 'eic.workflow.twg-endorsement',
            'production'               => 'eic.workflow.production',
            'publication'              => 'eic.workflow.publication',
            default                    => "eic.workflow.{$stage}",
        };

        if (!view()->exists($viewName)) {
            $viewName = "eic.workflow.initial-assessment";
        }

        // Roster-scoped editor candidates for the editor_assignment stage —
        // only fetched for that stage since editorRoster() hits the DB.
        // The view used to build this itself via a global
        // User::role('editor')->get() call; it now trusts this variable.
        $editors = $stage === 'editor_assignment'
            ? $manuscript->journal->editorRoster()
            : collect();

        // MAHALAGA: Ipasa ang $stage sa view gamit ang compact
        return view($viewName, compact('manuscript', 'stage', 'round', 'currentRound', 'editorFeedbacks', 'editors'));
    }

    public function assessInitial(Request $request, Manuscript $manuscript)
    {
        $request->validate([
            'decision' => 'required|in:approve,revision,reject',
            'remarks' => 'nullable|string|max:1000',
            'deadline' => 'nullable|date',
            'eic_feedback_file' => 'nullable|file|mimes:pdf,docx|max:10240',
        ]);

        $nextStage = match ($request->decision) {
            'approve' => 'initial_assessment',
            'revision' => 'initial_assessment',
            'reject' => 'initial_assessment',
            default => 'initial_assessment',
        };

        $filePath = null;
        $pdfPreviewPath = null;

        // 1. I-save ang feedback gamit ang ating bagong editorial_feedbacks table
        $filePath = null;
        $pdfPreviewPath = null;

        if ($request->hasFile('eic_feedback_file')) {
            $uploadedFile = $request->file('eic_feedback_file');
            $originalName = $uploadedFile->getClientOriginalName();
            
            $filePath = $uploadedFile->storeAs(
                "manuscripts/{$manuscript->id}/feedback", 
                time() . '_' . $originalName, 
                'public'
            );
            
            $extension = strtolower($uploadedFile->getClientOriginalExtension());
            $pdfPreviewPath = ($extension === 'pdf') ? $filePath : null; 
        }

        EditorialFeedback::create([
            'manuscript_id' => $manuscript->id,
            'user_id' => Auth::id(),
            'role_type' => 'eic',
            'stage'    => 'initial_assessment',
            'remarks' => $request->remarks,
            'file_path' => $filePath,
            'pdf_preview_path' => $pdfPreviewPath,
            'recommendation' => $request->decision,
            'deadline' => $request->deadline,
        ]);

        // 2. Kung aprubado, i-save/i-sync ang mga napiling files ng EIC para sa susunod na stage
        if ($request->decision === 'approve' && $request->has('selected_files')) {
            $manuscript->files()->update(['is_selected' => false]);
            
            // 🟢 I-update ang is_selected pati na rin ang round_assigned tungo sa kasalukuyang round (defaulting to 1)
            $manuscript->files()->whereIn('id', $request->input('selected_files'))->update([
                'is_selected' => true,
                'round_assigned' => $manuscript->current_round ?? 1
            ]);

            $selectedFiles = $manuscript->files()->whereIn('id', $request->input('selected_files'))->get();
            foreach ($selectedFiles as $file) {
                $extension = strtolower(pathinfo($file->file_path, PATHINFO_EXTENSION));
                
                // Kung ito ay Word doc at wala pang pdf_preview_path, i-convert na ngayon
                if (in_array($extension, ['docx', 'doc']) && empty($file->pdf_preview_path)) {
                    $convertedPath = $this->convertToPdf($file->file_path, 'manuscripts/previews');
                    $file->update(['pdf_preview_path' => $convertedPath]);
                }
            }
        }

        // 3. I-update ang stage ng manuscript
        $manuscript->update([
            'stage' => $nextStage,
        ]);

        if (in_array($request->decision, ['approve', 'reject'])) {
            $actualDays = round($manuscript->created_at->diffInDays(now(), true), 2);

            $manuscript->update([
                'actual_initial_assessment_days'  => $actualDays,
                'initial_assessment_completed_at' => $request->decision === 'approve' ? now() : null,
            ]);

            MlPrediction::where('manuscript_id', $manuscript->id)
                ->where('stage', 'initial_assessment')
                ->latest()
                ->first()
                ?->update(['actual_days' => $actualDays]);
        }

        // 4. Magpadala ng notification sa author
       if ($manuscript->user_id) {
            $author = User::find($manuscript->user_id);

            if ($author) {
                $message = match ($request->decision) {
                    'approve' => "Great news! Your manuscript ({$manuscript->reference_no}) has successfully passed the initial assessment and moved to the next stage.",
                    'revision' => "Your manuscript ({$manuscript->reference_no}) has been sent back for revision. Deadline: " . ($request->deadline ? \Carbon\Carbon::parse($request->deadline)->format('F d, Y') : 'None'),
                    'reject' => "We regret to inform you that your manuscript ({$manuscript->reference_no}) has been rejected after initial editorial review.",
                    default => "Your manuscript status has been updated.",
                };

                $author->notify(new ManuscriptNotification(
                    $message,
                    route('author.manuscripts.stage', $manuscript->id)
                ));
            }
        }

        // Kung nireject, i-redirect sa EIC dashboard
        if ($request->decision === 'reject') {
            return redirect()->route('eic.dashboard')->with('success', 'Manuscript has been rejected successfully.');
        }

        // Kung aprubado, dalhin ang EIC sa agreement confirmation step view
        $redirectStage = ($request->decision === 'approve') ? 'agreement_confirmation' : $nextStage;

        return redirect()->route('eic.manuscripts.stage', [$manuscript, $redirectStage])->with('success', 'Assessment submitted successfully.');
    }

    public function assignEditor(Request $request, Manuscript $manuscript)
    {
        // 1. I-validate na ang napiling user ay nasa roster ng journal na ito
        // (dating global User::role('editor') check lang — pinaigting para
        // hindi ma-assign ang editor na wala sa journal_staff roster).
        $rosterIds = $manuscript->journal->editorRoster()->pluck('id');

        $request->validate([
            'editor_id' => ['required', Rule::in($rosterIds)],
        ], [
            'editor_id.in' => 'Selected editor is not on this journal\'s staff roster.',
        ]);

        // 2. I-update ang manuscript
        $manuscript->update([
            'assigned_editor_id' => $request->editor_id,
            'stage' => 'peer_review',
        ]);

        // RF-2: this is the actual start of peer-review handling — not the
        // Author Agreement step that first flips stage to 'peer_review'
        // (no editor or reviewer exists yet at that point), and not
        // reviewer_assigned_at (that's "time to first reviewer," a
        // narrower metric). Guarded so re-assigning the editor mid-flow
        // never resets an already-started clock.
        if (is_null($manuscript->peer_review_started_at)) {
            $manuscript->update(['peer_review_started_at' => now()]);
        }

        // 3. Kunin ang impormasyon ng napiling Editor
        $editor = User::findOrFail($request->editor_id);

        // 4. Magpadala ng Notification sa Editor
        $editor->notify(new ManuscriptNotification(
            "You have been assigned as the Section Editor for manuscript: {$manuscript->reference_no} ({$manuscript->title}).",
            route('editor.manuscripts.stage', $manuscript->id)
        ));

        return redirect()->route('eic.manuscripts.stage', [$manuscript, 'final_editorial_decision'])
                         ->with('success', 'Editor successfully assigned and notified.');
    }

    public function submitFinalDecision(Request $request, Manuscript $manuscript)
    {
        $request->validate([
            'decision' => 'required|in:accept,minor_revision,major_revision,reject',
            'remarks' => 'nullable|string|max:2000',
            'selected_file_ids' => 'required_if:decision,accept|array',
            'deadline' => 'nullable|date',
            'revision_files.*' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'include_annotations' => 'nullable|boolean',
        ]);

        $filePaths = [];
        $pdfPreviewPaths = [];

        if ($request->hasFile('revision_files')) {
            foreach ($request->file('revision_files') as $file) {
                $originalName = $file->getClientOriginalName();
                
                $path = $file->storeAs(
                    "manuscripts/{$manuscript->id}/feedback", 
                    time() . '_' . $originalName, 
                    'public'
                );
                
                $filePaths[] = $path;

                $extension = strtolower($file->getClientOriginalExtension());
                $pdfPreviewPaths[] = ($extension === 'pdf') ? $path : null;
            }
        }

       if ($request->decision === 'accept' && $request->has('selected_file_ids')) {
            // 🟢 HUWAG GALAWIN ANG LAHAT. I-update lamang ang is_selected para sa mga tiyak na napiling ID 
            // habang sinisigurong naka-tali ito sa kasalukuyang round ($manuscript->current_round).
            $currentRound = $manuscript->current_round ?? 1;

            // I-unselect muna ang mga nasa kasalukuyang round para malinis ang pagpili
            $manuscript->files()->where('round_assigned', $currentRound)->update(['is_selected' => false]);

            // I-set ang is_selected sa mga pinili ng EIC
            $manuscript->files()->whereIn('id', $request->input('selected_file_ids'))->update([
                'is_selected' => true,
                'round_assigned' => $currentRound
            ]);

            $selectedFiles = $manuscript->files()->whereIn('id', $request->input('selected_file_ids'))->get();
            foreach ($selectedFiles as $file) {
                $extension = strtolower(pathinfo($file->file_path, PATHINFO_EXTENSION));
                if (in_array($extension, ['docx', 'doc']) && empty($file->pdf_preview_path)) {
                    $convertedPath = $this->convertToPdf($file->file_path, 'manuscripts/previews');
                    $file->update(['pdf_preview_path' => $convertedPath]);
                }
            }
       }

        $remarks = $request->remarks ?? 'Final decision processed.';

        // if ($request->has('include_reviews')) {
        //    $includedReviews = \App\Models\Review::whereIn('id', $request->include_reviews)->get();
            
        //    $remarks .= "\n\n--- Reviewer Feedback Summary ---\n";
        //    foreach ($includedReviews as $rev) {
        //        $remarks .= "\n• " . ($rev->comments_to_author_and_editor ?? 'No comments provided.') . "\n";
        //    }
        // }

        EditorialFeedback::create([
            'manuscript_id' => $manuscript->id,
            'user_id' => Auth::id(),
            'role_type' => 'eic',
            'stage' => 'final_editorial_decision',
            'recommendation' => $request->decision,
            'remarks' => $remarks,
            'deadline' => $request->deadline,
            'round' => $manuscript->current_round,
            'include_annotations' => $request->has('include_annotations'),
            'file_path' => !empty($request->selected_file_ids) ? json_encode($request->selected_file_ids) : (!empty($filePaths) ? json_encode($filePaths) : null),
            'pdf_preview_path' => !empty($pdfPreviewPaths) ? json_encode($pdfPreviewPaths) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $nextStage = match ($request->decision) {
            // NOTE: 'accept' used to jump straight to 'production', but production
            // should only be reached once the TWG Coordinator actually endorses the
            // manuscript (see submitEndorsement()). Setting it to 'production' here
            // caused the TWG Endorsement page to treat the manuscript as already
            // endorsed the instant the EIC accepted it, hiding the decision buttons
            // before TWG ever made a decision.
            'accept'           => 'twg_endorsement',
            'minor_revision'   => 'revision',
            'major_revision'   => 'revision',
            'reject'           => 'final_editorial_decision',
            default            => 'final_editorial_decision',
        };

        $manuscript->update(['stage' => $nextStage]);

        // RF-2: this decision — whichever of the four it is — is what
        // closes out Peer Review. Do NOT gate this on reviewer completion;
        // confirmed the workflow already allows approval with reviewers
        // still outstanding, and duration must reflect that same rule.
        // 'reject' still counts as a completion: stage still moves off
        // 'peer_review' (to 'final_editorial_decision'), so the clock
        // still stops here.
        if ($manuscript->peer_review_started_at) {
            $actualPeerReviewDays = round(
                $manuscript->peer_review_started_at->diffInDays(now(), true),
                2
            );

            $manuscript->update([
                'peer_review_completed_at' => now(),
                'actual_peer_review_days' => $actualPeerReviewDays,
            ]);

            // Single row per manuscript+stage (locked decision: option b —
            // recalculation overwrites predicted_days/model_version/
            // predicted_at in place rather than adding a second row; the
            // early estimate is preserved inside input_features, not as a
            // separate ml_predictions row). Backfilling actual_days here
            // works whether this row is still the early estimate or has
            // since been recalculated.
            MlPrediction::where('manuscript_id', $manuscript->id)
                ->where('stage', 'peer_review')
                ->first()
                ?->update(['actual_days' => $actualPeerReviewDays]);
        }

        // RF-3: this is the start of a Revision episode. Fires only for
        // minor_revision/major_revision — the two decisions that actually
        // send the manuscript to 'revision' (see $nextStage above).
        //
        // Guard explained: revision_started_at must be set once per
        // episode, not once ever. A manuscript that already completed a
        // prior Revision episode (revision_completed_at is set) and is
        // now being sent to revision again after a subsequent
        // peer-review round needs a FRESH start timestamp for the new
        // episode. Checking revision_completed_at (rather than only
        // revision_started_at) is what distinguishes "still inside the
        // same not-yet-finished episode" (skip — should not happen given
        // this function only runs once per final decision, but guards
        // against a duplicate submission of the same decision) from "a
        // previous episode already closed out, this is a new one" (reset).
        if (in_array($request->decision, ['minor_revision', 'major_revision'])) {
            if (is_null($manuscript->revision_started_at) || $manuscript->revision_completed_at) {
                $manuscript->update([
                    'revision_started_at' => now(),
                    'revision_completed_at' => null,
                ]);
            }

            // Reviewer count for the round that was just reviewed —
            // current_round hasn't been touched by this function yet
            // (only $nextStage/stage are updated above; current_round is
            // only ever incremented in EditorController's post-revision
            // actions), so $manuscript->current_round here still refers
            // to the round whose outcome is this decision.
            $reviewerCount = $manuscript->reviewers()
                ->wherePivot('round', $manuscript->current_round ?? 1)
                ->count();

            $revisionPrediction = MlPrediction::firstOrCreate(
                ['manuscript_id' => $manuscript->id, 'stage' => 'revision']
            );

            app(\App\Services\MlPredictionService::class)->predictRevision($revisionPrediction, [
                'subject_area' => $manuscript->subjectArea->name ?? $manuscript->subject_area,
                'page_count' => $manuscript->page_count,
                'revision_type' => $request->decision,
                'peer_review_duration_days' => $manuscript->actual_peer_review_days !== null
                    ? (float) $manuscript->actual_peer_review_days
                    : null,
                'reviewer_count' => $reviewerCount,
            ]);
        }

        // 5. Notify the assigned editor and the manuscript's author about this decision.
        //    Standard editorial practice (as in OJS-style systems): an "editorial
        //    decision" notification always reaches both the handling editor and the
        //    corresponding author at the same time, so neither side is left guessing.
        $editorMessages = [
            'accept'         => "Manuscript {$manuscript->reference_no} ({$manuscript->title}) was accepted by the EIC and is proceeding to TWG endorsement.",
            'minor_revision' => "Manuscript {$manuscript->reference_no} ({$manuscript->title}) was sent back for minor revisions.",
            'major_revision' => "Manuscript {$manuscript->reference_no} ({$manuscript->title}) was sent back for major revisions.",
            'reject'         => "Manuscript {$manuscript->reference_no} ({$manuscript->title}) was rejected at the final editorial decision stage.",
        ];

        if ($manuscript->assignedEditor) {
            $manuscript->assignedEditor->notify(new ManuscriptNotification(
                $editorMessages[$request->decision] ?? "The final editorial decision for manuscript {$manuscript->reference_no} has been recorded.",
                route('editor.manuscripts.stage', $manuscript->id)
            ));
        }

        if ($manuscript->user_id) {
            $author = User::find($manuscript->user_id);

            if ($author) {
                $deadlineText = $request->deadline ? ' Deadline: ' . \Carbon\Carbon::parse($request->deadline)->format('F d, Y') . '.' : '';

                $authorMessage = match ($request->decision) {
                    'accept' => "Congratulations! Your manuscript ({$manuscript->reference_no}) has been accepted and is now moving into production.",
                    'minor_revision', 'major_revision' => "Your manuscript ({$manuscript->reference_no}) requires revisions." . ($request->remarks ? " Editor's remarks: {$request->remarks}" : '') . $deadlineText,
                    'reject' => "We regret to inform you that your manuscript ({$manuscript->reference_no}) was not accepted for publication.",
                    default => "There has been an update on your manuscript ({$manuscript->reference_no}).",
                };

                $author->notify(new ManuscriptNotification(
                    $authorMessage,
                    route('author.manuscripts.stage', $manuscript->id)
                ));
            }
        }

        $redirectStage = ($request->decision === 'accept') ? 'twg_endorsement' : $nextStage;

        return redirect()->route('eic.manuscripts.stage', [$manuscript, $redirectStage])
            ->with('success', 'Final decision submitted successfully.');
    }

    public function submitEndorsement(Request $request, Manuscript $manuscript)
    {
        // Only "Send Back" needs a mandatory reason. Forwarding to TWG can carry
        // an optional handoff note instead.
        $request->validate([
            'decision'      => 'required|in:endorse,endorse_with_comments,not_endorse',
            'justification' => 'required_if:decision,not_endorse|nullable|string|max:2000',
        ]);

        EditorialFeedback::create([
            'manuscript_id'  => $manuscript->id,
            'user_id'        => Auth::id(),
            'role_type'      => 'twg',
            'stage'          => 'twg_endorsement',
            'remarks'        => $request->justification,
            'recommendation' => $request->decision,
        ]);

        if ($request->decision === 'not_endorse') {
            $manuscript->update(['stage' => 'final_editorial_decision']);

            if ($manuscript->assignedEditor) {
                $manuscript->assignedEditor->notify(new ManuscriptNotification(
                    "The EIC returned manuscript {$manuscript->reference_no} ({$manuscript->title}) " .
                    "from TWG Endorsement back to Final Editorial Decision. Reason: {$request->justification}",
                    route('editor.manuscripts.stage', $manuscript->id)
                ));
            }

            if ($manuscript->user_id) {
                $author = User::find($manuscript->user_id);

                if ($author) {
                    $author->notify(new ManuscriptNotification(
                        "Your manuscript ({$manuscript->reference_no}) was returned to the editorial team " .
                        "for further review before it can proceed to production. The Editor-in-Chief will " .
                        "follow up with any next steps.",
                        route('author.manuscripts.stage', $manuscript->id)
                    ));
                }
            }

            return redirect()->route('eic.manuscripts.stage', [$manuscript, 'final_editorial_decision'])
                ->with('success', 'Manuscript was sent back to the Final Editorial Decision stage. The editor and author have been notified.');
        }

        $manuscript->update(['stage' => 'production']);

        // Paunang hula para sa production gamit ang zero workload bago pa mag-assign ng staff
        try {
            app(\App\Services\MlPredictionService::class)->getProductionPrediction($manuscript, 0, 0);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Failed to generate initial production prediction: ' . $e->getMessage());
        }

        $twgCoordinator = $manuscript->journal?->twgCoordinator;

        if ($twgCoordinator) {
            $twgCoordinator->notify(new ManuscriptNotification(
                "Manuscript {$manuscript->reference_no} ({$manuscript->title}) has been endorsed " .
                "by the EIC and is ready for TWG production.",
                route('twg.manuscripts.stage', $manuscript->id)
            ));
        }

        if ($manuscript->user_id) {
            $author = User::find($manuscript->user_id);

            if ($author) {
                $author->notify(new ManuscriptNotification(
                    "Your manuscript ({$manuscript->reference_no}) has been endorsed by the " .
                    "Editor-in-Chief and has entered production.",
                    route('author.manuscripts.stage', $manuscript->id)
                ));
            }
        }

        return redirect()->route('eic.manuscripts.stage', [$manuscript, 'production'])
            ->with('success', 'Manuscript forwarded to the TWG Coordinator successfully.');
    }
}