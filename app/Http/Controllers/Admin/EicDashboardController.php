<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Journal;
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
        // Only the journals this user is the EIC of. (The view used to fall back to ALL journals.)
        $eicJournalIds = Journal::where('eic_id', Auth::id())->pluck('id')->all();

        $manuscripts = Manuscript::with(['user', 'journal'])
            ->whereIn('journal_id', $eicJournalIds)
            ->latest()
            ->get();

        return view('eic.dashboard', compact('manuscripts', 'eicJournalIds'));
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
                $targetStage = $dbStage;
            }

            elseif ($dbStage === 'peer_review') {
                $hasEditorRecommendation = DB::table('editorial_feedbacks')
                    ->where('manuscript_id', $manuscript->id)
                    ->where('role_type', 'editor')
                    ->whereIn('stage', ['editor_recommendation', 'revision_recommendation'])
                    ->exists();

                $targetStage = $hasEditorRecommendation ? 'final_editorial_decision' : 'editor_assignment';
            }
            elseif ($manuscript->assigned_editor_id) {
                $targetStage = 'final_editorial_decision';
            } else {
                $targetStage = $dbStage;
            }

            return redirect()->route('eic.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $targetStage]);
        }
        
        $manuscript->load(['journal', 'files', 'feedbacks', 'assignedEditor', 'reviews.reviewer', 'publicationIssue', 'mlPredictions', 'stageSchedules']);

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

        $editors = $stage === 'editor_assignment'
            ? $manuscript->journal->editorRoster()
            : collect();

        return view($viewName, compact('manuscript', 'stage', 'round', 'currentRound', 'editorFeedbacks', 'editors'));
    }

    public function assessInitial(Request $request, Manuscript $manuscript)
    {
        $request->validate([
            'decision' => 'required|in:approve,revision,reject',
            'remarks' => 'nullable|string|max:1000',
            'deadline' => 'nullable|date',
            'eic_feedback_file' => 'nullable|file|mimes:pdf,docx|max:10240',
            'selected_files' => 'required_if:decision,approve|array|min:1',
        ], [
            'eic_feedback_file.mimes' => 'File must be a PDF or DOCX document.',
            'eic_feedback_file.max' => 'File may not be greater than 10MB.',
            'selected_files.required_if' => 'Please select at least one file to proceed in peer review stage.',
        ]);

        $nextStage = match ($request->decision) {
            'approve' => 'initial_assessment',
            'revision' => 'initial_assessment',
            'reject' => 'initial_assessment',
            default => 'initial_assessment',
        };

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

        if ($request->decision === 'approve' && $request->has('selected_files')) {
            $manuscript->files()->update(['is_selected' => false]);
            
            $manuscript->files()->whereIn('id', $request->input('selected_files'))->update([
                'is_selected' => true,
                'round_assigned' => $manuscript->current_round ?? 1
            ]);

            $selectedFiles = $manuscript->files()->whereIn('id', $request->input('selected_files'))->get();
            foreach ($selectedFiles as $file) {
                $extension = strtolower(pathinfo($file->file_path, PATHINFO_EXTENSION));
                
                if (in_array($extension, ['docx', 'doc']) && (empty($file->pdf_preview_path) || str_ends_with(strtolower($file->pdf_preview_path), '.docx') || str_ends_with(strtolower($file->pdf_preview_path), '.doc'))) {
                    $convertedPath = $this->convertToPdf($file->file_path, 'manuscripts/previews');
                    $file->update(['pdf_preview_path' => $convertedPath]);
                }
            }
        }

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

            rescue(function () use ($manuscript, $actualDays) {
                $scheduler = app(\App\Services\TimelineScheduler::class);
                $scheduler->markStarted($manuscript, 'initial_assessment', $manuscript->created_at);
                $scheduler->markCompleted($manuscript, 'initial_assessment', now(), (float) $actualDays);
            });
        }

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

        if ($request->decision === 'reject') {
            return redirect()->route('eic.dashboard')->with('success', 'Manuscript has been rejected successfully.');
        }

        $redirectStage = ($request->decision === 'approve') ? 'agreement_confirmation' : $nextStage;

        return redirect()->route('eic.manuscripts.stage', [$manuscript, $redirectStage])->with('success', 'Assessment submitted successfully.');
    }

    public function assignEditor(Request $request, Manuscript $manuscript)
    {
        $rosterIds = $manuscript->journal->editorRoster()->pluck('id');

        $request->validate([
            'editor_id' => ['required', Rule::in($rosterIds)],
        ], [
            'editor_id.in' => 'Selected editor is not on this journal\'s staff roster.',
        ]);

        $manuscript->update([
            'assigned_editor_id' => $request->editor_id,
            'stage' => 'peer_review',
        ]);

        if (is_null($manuscript->peer_review_started_at)) {
            $manuscript->update(['peer_review_started_at' => now()]);
        }

        rescue(fn () => app(\App\Services\TimelineScheduler::class)->markStarted($manuscript, 'peer_review'));
        rescue(fn () => app(\App\Services\Monitoring\StageMonitor::class)->refreshSafely($manuscript));

        $editor = User::findOrFail($request->editor_id);

        $editor->notify(new ManuscriptNotification(
            "You have been assigned as the Section Editor for manuscript: {$manuscript->reference_no} ({$manuscript->title}).",
            route('editor.manuscripts.stage', $manuscript->id)
        ));

        // ✅ FIX ISSUE #36: Dito sa 'editor_assignment' mananatili ang EIC, HINDI sa 'final_editorial_decision'
        return redirect()->route('eic.manuscripts.stage', [$manuscript, 'editor_assignment'])
                         ->with('success', 'Editor successfully assigned and notified.');
    }

    public function submitFinalDecision(Request $request, Manuscript $manuscript)
    {
        abort_if($manuscript->isWithdrawn(), 403, 'This manuscript has been withdrawn by the author.');

        $request->validate([
            'decision' => 'required|in:accept,minor_revision,major_revision,reject',
            'remarks' => 'nullable|string|max:2000',
            'selected_file_ids' => 'required_if:decision,accept|array',
            'deadline' => 'nullable|date',
            'revision_files.*' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'include_annotations' => 'nullable|boolean',
        ], [
            'decision.required' => 'Please select a final decision.',
            'decision.in' => 'The selected decision is invalid.',
            'selected_file_ids.required_if' => 'Please select at least one file for production.',
            'revision_files.*.file' => 'The uploaded item must be a valid file.',
            'revision_files.*.mimes' => 'Files must be a PDF, DOC, or DOCX document.',
            'revision_files.*.max' => 'File size must not exceed 10MB.',
        ]);

        $filePaths = [];
        $pdfPreviewPaths = [];

        if ($request->hasFile('revision_files')) {
            foreach ($request->file('revision_files') as $file) {
                if ($file->isValid()) {
                    $originalName = $file->getClientOriginalName();
                    
                    $path = $file->storeAs(
                        "manuscripts/{$manuscript->id}/feedback", 
                        time() . '_' . $originalName, 
                        'public'
                    );
                    
                    $filePaths[] = $path;
                }
            }
        }

        if ($request->decision === 'accept' && $request->has('selected_file_ids')) {
            $currentRound = $manuscript->current_round ?? 1;

            $manuscript->files()->where('round_assigned', $currentRound)->update(['is_selected' => false]);

            $manuscript->files()->whereIn('id', $request->input('selected_file_ids'))->update([
                'is_selected' => true,
                'round_assigned' => $currentRound
            ]);

            $selectedFiles = $manuscript->files()->whereIn('id', $request->input('selected_file_ids'))->get();
            foreach ($selectedFiles as $file) {
                $extension = strtolower(pathinfo($file->file_path, PATHINFO_EXTENSION));
                if (in_array($extension, ['docx', 'doc']) && (empty($file->pdf_preview_path) || str_ends_with(strtolower($file->pdf_preview_path), '.docx') || str_ends_with(strtolower($file->pdf_preview_path), '.doc'))) {
                    $convertedPath = $this->convertToPdf($file->file_path, 'manuscripts/previews');
                    $file->update(['pdf_preview_path' => $convertedPath]);
                }
            }
        }

        $remarks = $request->remarks ?? 'Final decision processed.';

        $finalFilePath = null;

        if (!empty($request->selected_file_ids)) {
            $finalFilePath = json_encode($request->selected_file_ids);
        } elseif (!empty($filePaths)) {
            $finalFilePath = json_encode($filePaths);
            $finalPdfPreviewPath = json_encode($pdfPreviewPaths);
        }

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
            'file_path' => $finalFilePath,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $nextStage = match ($request->decision) {
            'accept'           => 'twg_endorsement',
            'minor_revision'   => 'revision',
            'major_revision'   => 'revision',
            'reject'           => 'final_editorial_decision',
            default            => 'final_editorial_decision',
        };

        $manuscript->update(['stage' => $nextStage]);

        if ($manuscript->peer_review_started_at) {
            $actualPeerReviewDays = round(
                $manuscript->peer_review_started_at->diffInDays(now(), true),
                2
            );

            $manuscript->update([
                'peer_review_completed_at' => now(),
                'actual_peer_review_days' => $actualPeerReviewDays,
            ]);

            MlPrediction::where('manuscript_id', $manuscript->id)
                ->where('stage', 'peer_review')
                ->first()
                ?->update(['actual_days' => $actualPeerReviewDays]);

            rescue(fn () => app(\App\Services\TimelineScheduler::class)
                ->markCompleted($manuscript, 'peer_review', now(), (float) $actualPeerReviewDays));
        }

        if (in_array($request->decision, ['minor_revision', 'major_revision'])) {
            if (is_null($manuscript->revision_started_at) || $manuscript->revision_completed_at) {
                $manuscript->update([
                    'revision_started_at' => now(),
                    'revision_completed_at' => null,
                ]);
            }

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

        // Timeline: Revision exists only when the EIC asks for one. Accept skips it;
        // minor/major un-skips it (re-opening it if this is a second revision round).
        rescue(function () use ($manuscript, $request) {
            $scheduler = app(\App\Services\TimelineScheduler::class);

            if ($request->decision === 'accept') {
                $scheduler->skipStage($manuscript, 'revision', true, Auth::user());
            } elseif (in_array($request->decision, ['minor_revision', 'major_revision'], true)) {
                $scheduler->reopenStage($manuscript, 'revision', Auth::user());
                $scheduler->skipStage($manuscript, 'revision', false, Auth::user());
                $scheduler->markStarted($manuscript, 'revision');
            }
        });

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
        $request->validate([
            'decision'      => 'required|in:endorse,endorse_with_comments,not_endorse',
            'justification' => 'required_if:decision,not_endorse|nullable|string|max:2000',
        ], [
            'justification.required_if' => 'Please state the reason for sending back the manuscript.',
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

        // Production starts when the EIC endorses and the manuscript enters production.
        if (is_null($manuscript->production_started_at)) {
            $manuscript->update(['production_started_at' => now()]);
        }

        rescue(fn () => app(\App\Services\TimelineScheduler::class)->markStarted($manuscript, 'production'));

        try {
            // The production row is normally created (and given an early RF-4
            // estimate) at submission; only retry if that estimate is missing.
            $productionPrediction = \App\Models\MlPrediction::firstOrCreate(
                [
                    'manuscript_id' => $manuscript->id,
                    'stage' => 'production',
                ],
                [
                    'model_version' => 'rf4_early_v1',
                    'input_features' => [
                        'subject_area' => $manuscript->subjectArea->name ?? null,
                        'page_count' => $manuscript->page_count,
                    ],
                ]
            );

            if ($productionPrediction->predicted_days === null) {
                app(\App\Services\MlPredictionService::class)->predictProductionEarly($productionPrediction);
            }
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