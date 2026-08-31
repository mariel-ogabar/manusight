<?php

namespace App\Http\Controllers\Editor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\Manuscript;
use App\Models\User;
use App\Models\EditorialFeedback;
use App\Notifications\ManuscriptNotification;
use Illuminate\Validation\Rule;
use App\Traits\ConvertsDocumentsToPdf;

class EditorController extends Controller
{
    use ConvertsDocumentsToPdf;
    public function index(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $query = $user->editorAssignedManuscripts()->with(['journal', 'user', 'feedbacks'])->latest();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('reference_no', 'like', "%{$search}%");
            });
        }

        if ($request->filled('stage')) {
            $query->where('stage', $request->input('stage'));
        }

        $list = $query->get();

        $allAssigned = $user->editorAssignedManuscripts();
        $totalCount = $allAssigned->count();
        $underReviewCount = (clone $allAssigned)->where('stage', 'peer_review')->count();
        $needsRecCount = (clone $allAssigned)->where('stage', 'final_editorial_decision')->count();
        $acceptedCount = (clone $allAssigned)->where('stage', 'publication')->count();

        // Group the editor's assigned manuscripts by journal so different
        // journals' manuscripts never show up mixed together in one list
        // (mirrors author/eic dashboards).
        $journalFilter = $request->input('journal_search');

        $journalsQuery = \App\Models\Journal::whereIn('id', $user->editorAssignedManuscripts()->pluck('journal_id')->unique())
            ->withCount([
                'manuscripts as total_manuscripts_count' => function ($q) use ($user) {
                    $q->where('assigned_editor_id', $user->id);
                },
                'manuscripts as under_review_count' => function ($q) use ($user) {
                    $q->where('assigned_editor_id', $user->id)
                      ->where('stage', 'peer_review');
                },
                'manuscripts as needs_rec_count' => function ($q) use ($user) {
                    $q->where('assigned_editor_id', $user->id)
                      ->where('stage', 'final_editorial_decision');
                },
                'manuscripts as accepted_count' => function ($q) use ($user) {
                    $q->where('assigned_editor_id', $user->id)
                      ->where('stage', 'publication');
                },
            ]);

        if ($journalFilter) {
            $journalsQuery->where('title', 'like', "%{$journalFilter}%");
        }

        $editorJournals = $journalsQuery->orderBy('title')->get();

        return view('editor.dashboard', compact(
            'list', 
            'totalCount', 
            'underReviewCount', 
            'needsRecCount', 
            'acceptedCount',
            'editorJournals'
        ));
    }

    /**
     * List the current editor's assigned manuscripts, scoped to a single
     * journal, so manuscripts from different journals never mix
     * (mirrors Author\JournalController::manuscripts() and
     * Eic\JournalController::manuscripts()).
     */
    public function journalManuscripts(Request $request, \App\Models\Journal $journal)
    {
        /** @var User $user */
        $user = Auth::user();

        $query = $user->editorAssignedManuscripts()
            ->where('journal_id', $journal->id)
            ->with(['journal', 'user', 'feedbacks'])
            ->latest();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('reference_no', 'like', "%{$search}%");
            });
        }

        if ($request->filled('stage')) {
            $query->where('stage', $request->input('stage'));
        }

        $list = $query->get();

        // Stage counters for this journal, unaffected by the search/stage
        // filters above so the cards always reflect the journal's full
        // totals.
        $baseCounts = $user->editorAssignedManuscripts()->where('journal_id', $journal->id);

        $totalCount = (clone $baseCounts)->count();
        $underReviewCount = (clone $baseCounts)->where('stage', 'peer_review')->count();
        $needsRecCount = (clone $baseCounts)->where('stage', 'final_editorial_decision')->count();
        $acceptedCount = (clone $baseCounts)->where('stage', 'publication')->count();

        return view('editor.journals.manuscripts', compact(
            'journal',
            'list',
            'totalCount',
            'underReviewCount',
            'needsRecCount',
            'acceptedCount'
        ));
    }
    public function show(Manuscript $manuscript, $stage = null, $round = null)
    {
        /** @var User $user */
        $user = Auth::user();
        if ($manuscript->assigned_editor_id !== $user->id && !$user->hasRole('eic')) {
            abort(403, 'Unauthorized access to this manuscript workflow.');
        }

        $manuscript->load([
            'journal', 
            'files',
            'feedbacks', 
            'user', 
            'assignedEditor', 
            'reviewers',
            'keywords',
            'reviews.reviewer',
            'reviews.attachments'
        ]);

        $currentRound = $manuscript->current_round ?? 1;
        $round = $round ? (int)$round : $currentRound;

        $stage = $stage ?? 'reviewer_assignment';

        $isPastRound = $round < $currentRound;
        $isAcceptedForProduction = in_array($manuscript->stage, ['twg_endorsement', 'production', 'publication']);
        
        if (!$isPastRound && !$isAcceptedForProduction) {
            $hasReviewers = $manuscript->reviewers()->wherePivot('round', $round)->exists();
            $hasSubmittedReviews = $manuscript->reviews()->where('round', $round)->where('is_submitted', true)->exists();
            
            $latestEicFeedback = $manuscript->feedbacks
                ->where('role_type', 'eic')
                ->where('round', $round)
                ->sortByDesc('created_at')
                ->first();
            $isEicRequestedRevision = $latestEicFeedback && in_array($latestEicFeedback->recommendation, ['minor_revision', 'major_revision']);

            if ($stage === 'editor_recommendation' && !$hasReviewers && !$hasSubmittedReviews) {
                return redirect()->route('editor.manuscripts.stage', [$manuscript, 'reviewer_assignment', $round])
                                 ->with('error', 'This stage is locked until reviewers are assigned or reviews are submitted.');
            }

            if ($stage === 'revision' && !$isEicRequestedRevision && $manuscript->stage !== 'revision' && !$isAcceptedForProduction) {
                return redirect()->route('editor.manuscripts.stage', [$manuscript, 'reviewer_assignment', $round])
                                 ->with('error', 'Revision stage is currently locked.');
            }
        } elseif ($isPastRound && !$isAcceptedForProduction) {
            $roundHasReviewers = $manuscript->reviewers()->wherePivot('round', $round)->exists();
            $roundHasReviews = $manuscript->reviews()->where('round', $round)->where('is_submitted', true)->exists();
            $roundHasFeedback = $manuscript->feedbacks->where('role_type', 'eic')->where('round', $round)->isNotEmpty();

            if ($stage === 'revision' && !$roundHasFeedback && !$roundHasReviews) {
                $fallback = $roundHasReviewers ? 'editor_recommendation' : 'reviewer_assignment';
                return redirect()->route('editor.manuscripts.stage', [$manuscript, $fallback, $round])
                                 ->with('error', 'This stage was not reached in Round ' . $round);
            }
        }

        $assignedReviewerIdsForRound = $manuscript->reviewers()
            ->wherePivot('round', $round)
            ->pluck('users.id')
            ->toArray();

        $recommendedReviewers = $this->getReviewerRecommendations($manuscript)
            ->filter(function($reviewer) use ($assignedReviewerIdsForRound) {
                return !is_null($reviewer->password) && !in_array($reviewer->id, $assignedReviewerIdsForRound);
            });

        $assignedReviewerIds = $manuscript->reviewers->pluck('id')->toArray();

        if ($stage === 'editor_recommendation') {
            $viewName = "editor.workflow.evaluation";
        } elseif ($stage === 'revision') {
            $viewName = "editor.workflow.revision";
        } elseif ($stage === 'reviewer_assignment') {
            $viewName = "editor.workflow.reviewer-assignment";
        } else {
            $viewName = "editor.workflow.{$stage}";
        }

        if (!view()->exists($viewName)) {
            $viewName = "editor.workflow.reviewer-assignment";
        }

        return view($viewName, compact('manuscript', 'stage', 'round', 'currentRound', 'recommendedReviewers', 'assignedReviewerIds'));
    }

    private function getReviewerRecommendations(Manuscript $manuscript)
    {
        $manuscriptKeywords = $manuscript->keywords->pluck('keyword')->toArray();

        // Pool is every reviewer in the app, not just this journal's
        // roster — the roster feature no longer manages reviewers, so any
        // reviewer is eligible for invitation on any journal, filtered by
        // keyword/expertise match below.
        $reviewers = User::role('reviewer')->with('reviewerExpertises')->get();

        return $reviewers
        ->map(function($reviewer) use ($manuscriptKeywords) {
            $activeWorkload = DB::table('manuscript_reviewer')
                ->where('reviewer_id', $reviewer->id)
                ->whereIn('status', ['invited', 'in_progress'])
                ->count();

            $expertiseList = $reviewer->reviewerExpertises->pluck('expertise')->toArray();
            
            // Algorithm: I-intersect ang keywords ng manuscript at expertise ng reviewer
            $matchedKeywords = array_intersect(
                array_map('strtolower', $manuscriptKeywords), 
                array_map('strtolower', $expertiseList)
            );
            
            $matchScore = count($matchedKeywords);
            
            // Business Logic: RECOMMENDED kung tugma ang keywords at mababa ang active workload
            $reviewer->is_recommended = ($matchScore > 0 && $activeWorkload < 3);
            $reviewer->match_score = $matchScore;
            $reviewer->active_workload = $activeWorkload;

            return $reviewer;
        })
        ->sortByDesc('match_score');
    }
    
    public function assignReviewers(Request $request, Manuscript $manuscript)
    {
        // Reject any reviewer_id that doesn't actually hold the reviewer
        // role app-wide — closes the hole where a tampered request could
        // assign a non-reviewer even though the UI only offers reviewers.
        // No longer scoped to this journal's roster: any reviewer in the
        // app is eligible for invitation on any journal.
        $reviewerIds = User::role('reviewer')->pluck('id')->toArray();

        $request->validate([
            // 'reviewers_limit' => 'required|integer|min:1',
            'reviewer_ids' => ['required', 'array', 'min:1'], /*'max:' . $request->reviewers_limit],*/
            'reviewer_ids.*' => ['exists:users,id', Rule::in($reviewerIds)],
            'review_type' => 'required|string|in:Single Blind Review,Double Blind Review,Open',
            'response_due_date' => 'required|date',
            'review_due_date' => 'required|date|after_or_equal:response_due_date',
            'message' => 'required|string',
        ], [
            'reviewer_ids.max' => 'The number of selected reviewers cannot exceed the reviewers limit (:max).',
            'reviewer_ids.*.in' => 'One or more selected users are not reviewers.',
        ]);

        $targetRound = $request->input('round', $manuscript->current_round ?? 1); 
        
        
        /* $enableLimit = $request->input('enable_limit') === 'yes';
        $reviewersLimit = $enableLimit ? (int) $request->reviewers_limit : 99;

        // 1. Bilangin kung ilan na ang kasalukuyang accepted o invited sa round na ito
        $currentAssignedCount = DB::table('manuscript_reviewer')
            ->where('manuscript_id', $manuscript->id)
            ->where('round', $targetRound)
            ->whereIn('status', ['invited', 'accepted', 'in_progress'])
            ->count();

        $incomingCount = count($request->reviewer_ids);

        // Siguraduhing hindi lalampas sa limit ang kabuuang bilang
        if (($currentAssignedCount + $incomingCount) > $reviewersLimit) {
            return back()->withErrors(['reviewer_ids' => 'The total number of assigned reviewers cannot exceed the limit of ' . $reviewersLimit]);
        }
        */

        foreach ($request->reviewer_ids as $reviewerId) {
            $existing = DB::table('manuscript_reviewer')
                ->where('manuscript_id', $manuscript->id)
                ->where('reviewer_id', $reviewerId)
                ->where('round', $targetRound)
                ->first();

            if (!$existing) {
                DB::table('manuscript_reviewer')->insert([
                    'manuscript_id'     => $manuscript->id,
                    'reviewer_id'       => $reviewerId,
                    'round'             => $targetRound,
                    'status'            => 'invited',
                    'review_type'       => $request->review_type,
                    'date_invited'      => now(),
                    'response_due_date' => $request->response_due_date,
                    'review_due_date'   => $request->review_due_date,
                ]);
            } else {
                DB::table('manuscript_reviewer')
                    ->where('manuscript_id', $manuscript->id)
                    ->where('reviewer_id', $reviewerId)
                    ->where('round', $targetRound)
                    ->update([
                        'status'            => 'invited',
                        'review_type'       => $request->review_type,
                        'date_invited'      => now(),
                        'response_due_date' => $request->response_due_date,
                        'review_due_date'   => $request->review_due_date,
                    ]);
            }

            // Magpadala ng notification sa reviewer
            $reviewer = User::find($reviewerId);
            if ($reviewer) {
                $emailMessage = "You have been invited to review manuscript: {$manuscript->reference_no} ({$manuscript->title}) for Round {$targetRound}.\n\n" .
                                "Review Type: {$request->review_type}\n" .
                                "Response Due Date: {$request->response_due_date}\n" .
                                "Review Due Date: {$request->review_due_date}\n\n" .
                                "Editor's Message:\n\"{$request->message}\"";

                $reviewer->notify(new ManuscriptNotification(
                    $emailMessage,
                    route('reviewer.manuscripts.show', $manuscript->id)
                ));
            }
        }

        /* 🟢 AUTO-CANCEL LOGIC (Mag-i-trigger lang kung 'yes' ang pinili sa limit)
        if ($enableLimit) {
            $acceptedCount = DB::table('manuscript_reviewer')
                ->where('manuscript_id', $manuscript->id)
                ->where('round', $targetRound)
                ->where('status', 'accepted')
                ->count();

            if ($acceptedCount >= $reviewersLimit) {
                $pendingReviewers = DB::table('manuscript_reviewer')
                    ->where('manuscript_id', $manuscript->id)
                    ->where('round', $targetRound)
                    ->where('status', 'invited')
                    ->get();

                foreach ($pendingReviewers as $pending) {
                    DB::table('manuscript_reviewer')
                        ->where('manuscript_id', $manuscript->id)
                        ->where('reviewer_id', $pending->reviewer_id)
                        ->where('round', $targetRound)
                        ->update(['status' => 'cancelled']);

                    $revUser = User::find($pending->reviewer_id);
                    if ($revUser) {
                        $revUser->notify(new ManuscriptNotification(
                            "The review invitation for manuscript {$manuscript->reference_no} ({$manuscript->title}) has been cancelled because the required number of reviewers has already been reached.",
                            route('reviewer.dashboard')
                        ));
                    }
                }
            }
        }
            */

        return redirect()->route('editor.manuscripts.stage', [$manuscript, 'peer_review_progress', $targetRound])
                         ->with('success', 'Reviewers successfully assigned and notified.');
    }

    public function cancelReviewer(Request $request, Manuscript $manuscript, User $reviewer)
    {
        $request->validate([
            'reason' => 'required|string',
            'round' => 'required|integer',
        ]);

        $targetRound = $request->input('round');

        // Kunin ang kasalukuyang status ng reviewer sa pivot table bago i-cancel
        $pivotRecord = DB::table('manuscript_reviewer')
            ->where('manuscript_id', $manuscript->id)
            ->where('reviewer_id', $reviewer->id)
            ->where('round', $targetRound)
            ->first();

        $currentStatus = $pivotRecord->status ?? 'invited';

        // I-update ang status sa pivot table patungong 'cancelled'
        DB::table('manuscript_reviewer')
            ->where('manuscript_id', $manuscript->id)
            ->where('reviewer_id', $reviewer->id)
            ->where('round', $targetRound)
            ->update(['status' => 'cancelled']);

        // Notification message gamit ang iisang reason na nilagay mo
        if ($currentStatus === 'invited') {
            $notificationText = "Your review invitation for manuscript {$manuscript->reference_no} ({$manuscript->title}) (Round {$targetRound}) has been cancelled.\n\nReason: {$request->reason}";
        } else {
            $notificationText = "Your assigned review for manuscript {$manuscript->reference_no} ({$manuscript->title}) (Round {$targetRound}) has been unassigned/cancelled.\n\nReason: {$request->reason}";
        }

        // Magpadala ng email/notification sa reviewer
        $reviewer->notify(new ManuscriptNotification(
            $notificationText,
            route('reviewer.dashboard')
        ));

        return back()->with('success', "Reviewer {$reviewer->name} has been successfully cancelled and notified.");
    }

    public function showEvaluation(Manuscript $manuscript)
    {
        $manuscript->load([
            'reviews.reviewer',
            'reviews.attachments',
            'files'
        ]);

        return view('editor.workflow.evaluation', compact('manuscript'));
    }

    public function storeRecommendation(Request $request, Manuscript $manuscript)
    {
        $request->validate([
            'editor_recommendation' => 'required|in:accept,minor_revision,major_revision,decline',
            'editor_comments' => 'nullable|string',
        ]);

        $stageToSave = $request->input('feedback_stage');

        // I-save sa editorial_feedbacks table gamit ang tamang columns mula sa database mo
        DB::table('editorial_feedbacks')->insert([
            'manuscript_id' => $manuscript->id,
            'user_id' => Auth::id(),
            'role_type' => 'editor',
            'stage'          => $stageToSave, 
            'recommendation' => $request->editor_recommendation,
            'remarks' => $request->editor_comments,
            'round' => $manuscript->current_round,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $redirectRoute = $stageToSave === 'revision_recommendation' ? 'revision' : 'editor_recommendation';

        return redirect()->route('editor.manuscripts.stage', [$manuscript, $redirectRoute])
                         ->with('success', 'Recommendation successfully submitted to the Editor-in-Chief.');
    }

    public function updateReviewerDeadline(Request $request, Manuscript $manuscript, User $reviewer)
    {
        $request->validate([
            'response_due_date' => 'required|date',
            'review_due_date' => 'required|date|after_or_equal:response_due_date',
            'round' => 'required|integer',
        ]);

        $targetRound = $request->input('round');

        // I-update ang mga deadlines sa pivot table para sa partikular na round
        DB::table('manuscript_reviewer')
            ->where('manuscript_id', $manuscript->id)
            ->where('reviewer_id', $reviewer->id)
            ->where('round', $targetRound)
            ->update([
                'response_due_date' => $request->response_due_date,
                'review_due_date' => $request->review_due_date,
            ]);

        // Magpadala ng notification sa reviewer na binago/in-extend ang kanilang deadline
        $reviewer->notify(new ManuscriptNotification(
            "Your review deadlines for manuscript {$manuscript->reference_no} ({$manuscript->title}) (Round {$targetRound}) have been updated.\n\nResponse Due Date: {$request->response_due_date}\nReview Due Date: {$request->review_due_date}",
            route('reviewer.manuscripts.show', $manuscript->id)
        ));

        return back()->with('success', "Review deadlines for {$reviewer->name} have been successfully updated.");
    }

    public function storePostRevisionAction(Request $request, Manuscript $manuscript)
    {
        $request->validate([
            'action_type' => 'required|in:direct_recommendation,second_round_review',
            'editor_comments' => 'nullable|string',
        ]);

        if ($request->action_type === 'second_round_review') {
            
            $request->validate([
                'selected_files' => 'required|array|min:1',
                'selected_files.*' => 'exists:manuscript_files,id'
            ], [
                'selected_files.required' => 'Please select at least one file to proceed with the next round.'
            ]);

            // 1. Kunin ang kasalukuyang round at dagdagan ng 1
            $currentRound = $manuscript->current_round ?? 1;
            $nextRound = $currentRound + 1;

            // 2. I-update ang manuscript papunta sa bagong round at ibalik sa reviewer assignment
            $manuscript->update([
                'stage' => 'peer_review',
                'current_round' => $nextRound
            ]);

            // 3. I-unselect muna ang lahat ng lumang selected files para sa bagong round
            // $manuscript->files()->update(['is_selected' => false]);

            // 4. Kopyahin ang row sa database gamit ang replicate() para sa bagong round
            // Ang orihinal na row ay mananatili sa lumang round (kita pa rin sa revision files ng nakaraan),
            // at ang bagong row naman ay magsisilbing "Files for Review" para sa bagong round.
            foreach ($request->selected_files as $fileId) {
                $originalFile = \App\Models\ManuscriptFile::find($fileId);
                if ($originalFile) {
                    $newFileEntry = $originalFile->replicate(); 
                    $newFileEntry->round_assigned = $nextRound; 
                    $newFileEntry->is_selected = true;          
                    
                    if (!empty($originalFile->pdf_preview_path)) {
                        $newFileEntry->pdf_preview_path = $originalFile->pdf_preview_path;
                    } else {
                        $extension = strtolower(pathinfo($originalFile->file_path, PATHINFO_EXTENSION));
                        if ($extension === 'pdf') {
                            $newFileEntry->pdf_preview_path = $originalFile->file_path;
                        } elseif (in_array($extension, ['docx', 'doc'])) {
                            // I-convert sa PDF para sa preview ng reviewers
                            $newFileEntry->pdf_preview_path = $this->convertToPdf($originalFile->file_path, 'manuscripts/previews');
                        }
                    }

                    $newFileEntry->save();
                }
            }

            // 4. I-save ang feedback record para sa bagong round
            DB::table('editorial_feedbacks')->insert([
                'manuscript_id' => $manuscript->id,
                'user_id' => Auth::id(),
                'role_type' => 'editor',
                'stage' => 'reviewer_assignment',
                'recommendation' => 'new_round_started',
                'round' => $nextRound,
                'remarks' => $request->editor_comments ?? 'Editor initiated Review Round ' . $nextRound,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return redirect()->route('editor.manuscripts.stage', [$manuscript, 'reviewer_assignment', $nextRound])
                             ->with('success', "Successfully initiated Round {$nextRound}. Selected files are queued. You may now assign reviewers for this round.");
        }
    }

    public function startNextReviewRound(Request $request, Manuscript $manuscript)
    {
        // 1. Dagdagan ang current round ng manuscript ng 1
        $manuscript->increment('current_round');

        // 2. I-update ang stage ng manuscript pabalik sa Reviewer Assignment para sa bagong round
        $manuscript->update([
            'stage' => 'peer_review'
        ]);

        // 3. Mag-save ng feedback para i-record ang pagsisimula ng bagong round gamit ang bagong round column
        EditorialFeedback::create([
            'manuscript_id' => $manuscript->id,
            'user_id' => Auth::id(),
            'role_type' => 'editor',
            'stage' => 'reviewer_assignment',
            'round' => $manuscript->current_round,
            'recommendation' => 'new_round_started',
            'remarks' => 'Initiated Review Round ' . $manuscript->current_round,
        ]);

        return redirect()->route('editor.manuscripts.stage', [$manuscript, 'reviewer_assignment', $manuscript->current_round])
            ->with('success', 'Successfully initiated Round ' . $manuscript->current_round . '. You can now assign reviewers for this round.');
    }
}