<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Manuscript;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\EditorialFeedback;
use Illuminate\Support\Facades\Auth;
use App\Notifications\ManuscriptNotification;

class EicDashboardController extends Controller
{
    public function index()
    {
        $manuscripts = Manuscript::with(['user', 'journal'])->latest()->get();

        return view('eic.dashboard', compact('manuscripts'));
    }

    public function show(Manuscript $manuscript, $stage = null)
    {
        $dbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');

        $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
        $isApproved = $latestEicFeedback && $latestEicFeedback->recommendation === 'approve';
        
        $hasTwgFeedback = $manuscript->feedbacks->where('role_type', 'twg')->isNotEmpty();

        if (!$stage) {
            if ($dbStage === 'initial_assessment') {
                $targetStage = $isApproved ? 'agreement_confirmation' : 'initial_assessment';
            } 
            // KUNG MAY ASSIGNED EDITOR NA, HUWAG NA HUWAG MO NA SIYANG IBABATO SA EDITOR ASSIGNMENT
            elseif ($manuscript->assigned_editor_id) {
                // Kung nasa revision, ipakita ang final decision para makita ng EIC ang latest feedback
                $targetStage = ($dbStage === 'revision') ? 'final_editorial_decision' : 'final_editorial_decision';
            }
            elseif ($dbStage === 'peer_review') {
                $targetStage = 'editor_assignment';
            } 
            elseif ($dbStage === 'production' || $dbStage === 'twg_endorsement') {
                $targetStage = !$hasTwgFeedback ? 'twg_endorsement' : 'production';
            } else {
                $targetStage = $dbStage;
            }

            return redirect()->route('eic.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $targetStage]);
        }
        
        $manuscript->load(['journal', 'files', 'feedbacks', 'assignedEditor', 'reviews.reviewer']);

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
            'twg_endorsement',
            'production'               => 'eic.workflow.twg-endorsement',
            'publication'              => 'eic.workflow.publication',
            default                    => "eic.workflow.{$stage}",
        };

        if (!view()->exists($viewName)) {
            $viewName = "eic.workflow.initial-assessment";
        }

        // MAHALAGA: Ipasa ang $stage sa view gamit ang compact
        return view($viewName, compact('manuscript', 'stage', 'editorFeedbacks'));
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

        // 1. I-save ang feedback gamit ang ating bagong editorial_feedbacks table
        $filePath = null;
        if ($request->hasFile('eic_feedback_file')) {
            $filePath = $request->file('eic_feedback_file')->store("manuscripts/{$manuscript->id}/feedback", 'public');
        }

        EditorialFeedback::create([
            'manuscript_id' => $manuscript->id,
            'user_id' => Auth::id(),
            'role_type' => 'eic',
            'stage'    => 'initial_assessment',
            'remarks' => $request->remarks,
            'file_path' => $filePath,
            'recommendation' => $request->decision,
            'deadline' => $request->deadline,
        ]);

        // 2. Kung aprubado, i-save/i-sync ang mga napiling files ng EIC para sa susunod na stage
        if ($request->decision === 'approve' && $request->has('selected_files')) {
            $manuscript->files()->update(['is_selected' => false]);
            $manuscript->files()->whereIn('id', $request->input('selected_files'))->update(['is_selected' => true]);
        }

        // 3. I-update ang stage ng manuscript
        $manuscript->update([
            'stage' => $nextStage,
        ]);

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
        // 1. I-validate na ang napiling user ay may roleng editor/section editor
        $request->validate([
            'editor_id' => 'required|exists:users,id',
        ]);

        // 2. I-update ang manuscript
        $manuscript->update([
            'assigned_editor_id' => $request->editor_id,
            'stage' => 'peer_review',
        ]);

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
            'include_reviews' => 'nullable|array',
            'include_reviews.*' => 'exists:reviews,id',
        ]);

        $filePaths = [];
        if ($request->hasFile('revision_files')) {
            foreach ($request->file('revision_files') as $file) {
                // I-save ang file sa storage
                $path = $file->store("manuscripts/{$manuscript->id}/revisions", 'public');
                $filePaths[] = $path;
            }
        }

        // 1. Kunin ang remarks na isinulat ni EIC
        $remarks = $request->remarks ?? 'Final decision processed.';

        // 2. KUNG MAY PINILING ISAMANG REVIEWER COMMENTS, ISAMA ITO SA REMARKS
        if ($request->has('include_reviews')) {
            $includedReviews = \App\Models\Review::whereIn('id', $request->include_reviews)->get();
            
            $remarks .= "\n\n--- Reviewer Feedback Summary ---\n";
            foreach ($includedReviews as $rev) {
                $remarks .= "\n• " . ($rev->comments_to_author_and_editor ?? 'No comments provided.') . "\n";
            }
        }

        // 1. I-save sa editorial_feedbacks table
        EditorialFeedback::create([
            'manuscript_id' => $manuscript->id,
            'user_id' => Auth::id(),
            'role_type' => 'eic',
            'stage' => 'final_editorial_decision',
            'recommendation' => $request->decision,
            'remarks' => $remarks,
            'deadline' => $request->deadline,
            'file_path' => !empty($filePaths) ? json_encode($filePaths) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Tukuyin ang susunod na stage sa database
        $nextStage = match ($request->decision) {
            'accept'           => 'production', 
            'minor_revision'   => 'revision',
            'major_revision'   => 'revision',
            'reject'           => 'final_editorial_decision',
            default            => 'final_editorial_decision',
        };

        // 3. Kung 'accept', i-update ang is_selected ng mga piniling files
        if ($request->decision === 'accept' && $request->has('selected_file_ids')) {
            $manuscript->files()->update(['is_selected' => false]);
            $manuscript->files()->whereIn('id', $request->selected_file_ids)->update(['is_selected' => true]);
        }

        // 4. I-update ang stage ng manuscript sa database
        $manuscript->update(['stage' => $nextStage]);

        $redirectStage = ($request->decision === 'accept') ? 'twg_endorsement' : $nextStage;

        // 5. I-redirect nang diretso sa tamang workflow stage view sa halip na sa dashboard
        return redirect()->route('eic.manuscripts.stage', [$manuscript, $redirectStage])
            ->with('success', 'Final decision submitted successfully.');
    }

    public function submitEndorsement(Request $request, Manuscript $manuscript)
    {
        $request->validate([
            'decision'      => 'required|in:endorse,endorse_with_comments,not_endorse',
            'justification' => 'nullable|string|max:2000',
        ]);

        EditorialFeedback::create([
            'manuscript_id'  => $manuscript->id,
            'user_id'        => Auth::id(),
            'role_type'      => 'twg',
            'remarks'        => $request->justification,
            'recommendation' => $request->decision,
        ]);

        $manuscript->update(['stage' => 'production']);

        return redirect()->route('eic.dashboard')
            ->with('success', 'TWG endorsement submitted successfully.');
    }
}