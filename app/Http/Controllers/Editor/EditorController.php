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

class EditorController extends Controller
{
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

        return view('editor.dashboard', compact(
            'list', 
            'totalCount', 
            'underReviewCount', 
            'needsRecCount', 
            'acceptedCount'
        ));
    }

    public function manuscriptsIndex(Request $request)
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

        return view('editor.index', compact('list'));
    }

    public function reviewPanelEmpty()
    {
        /** @var User $user */
        $user = Auth::user();
        
        $latestManuscript = $user->editorAssignedManuscripts()->latest()->first();

        if ($latestManuscript) {
            return redirect()->route('editor.manuscripts.stage', [$latestManuscript->id, 'editor_recommendation']);
        }

        return view('editor.workflow.empty-panel');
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
        $isAcceptedForProduction = in_array($manuscript->stage, ['production']);
        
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

            if ($stage === 'revision' && !$isEicRequestedRevision && $manuscript->stage !== 'revision') {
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

        $recommendedReviewers = $this->getReviewerRecommendations($manuscript)
            ->filter(function($reviewer) {
                return !is_null($reviewer->password);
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

        return User::role('reviewer')
        ->with(['reviewerExpertises'])
        ->get()
        ->map(function($reviewer) use ($manuscriptKeywords) {
            $activeWorkload = DB::table('manuscript_reviewer')
                ->where('reviewer_id', $reviewer->id)
                ->whereIn('status', ['invited', 'in_progress'])
                ->count();

            $expertiseList = $reviewer->reviewerExpertises->pluck('expertise')->toArray();
            
            $matchedKeywords = array_intersect(
                array_map('strtolower', $manuscriptKeywords), 
                array_map('strtolower', $expertiseList)
            );
            
            $matchScore = count($matchedKeywords);
            
            $reviewer->is_recommended = ($matchScore > 0 && $activeWorkload < 3);
            $reviewer->match_score = $matchScore;
            $reviewer->active_workload = $activeWorkload;

            return $reviewer;
        })
        ->sortByDesc('match_score');
    }
    
    public function assignReviewers(Request $request, Manuscript $manuscript)
    {
        $request->validate([
            'reviewers_limit' => 'required|integer|min:1',
            'reviewer_ids' => ['required', 'array', 'min:1', 'max:' . $request->reviewers_limit],
            'reviewer_ids.*' => 'exists:users,id',
            'review_type' => 'required|string|in:Single Blind Review,Double Blind Review,Open',
            'response_due_date' => 'required|date',
            'review_due_date' => 'required|date|after_or_equal:response_due_date',
            'message' => 'required|string',
        ], [
            'reviewer_ids.max' => 'The number of selected reviewers cannot exceed the reviewers limit (:max).',
        ]);

        $targetRound = $request->input('round', $manuscript->current_round ?? 1); 

        foreach ($request->reviewer_ids as $reviewerId) {
            DB::table('manuscript_reviewer')->updateOrInsert(
                [
                    'manuscript_id' => $manuscript->id,
                    'reviewer_id'   => $reviewerId,
                    'round'         => $targetRound,
                ],
                [
                    'status'            => 'invited',
                    'review_type'       => $request->review_type,
                    'date_invited'      => now(),
                    'response_due_date' => $request->response_due_date,
                    'review_due_date'   => $request->review_due_date,
                ]
            );

            $reviewer = User::find($reviewerId);
            if ($reviewer) {
                $reviewer->notify(new ManuscriptNotification(
                    "You have been invited to review manuscript: {$manuscript->reference_no} ({$manuscript->title}) for Round {$targetRound}.",
                    route('reviewer.manuscripts.show', $manuscript->id)
                ));
            }
        }

        return redirect()->route('editor.manuscripts.stage', [$manuscript, 'peer_review_progress', $targetRound])
                         ->with('success', 'Reviewers successfully assigned and notified.');
    }

    public function showEvaluation(Manuscript $manuscript)
    {
        /** @var User $user */
        $user = Auth::user();
        if ($manuscript->assigned_editor_id !== $user->id && !$user->hasRole('eic')) {
            abort(403, 'Unauthorized access to this manuscript evaluation.');
        }

        $manuscript->load([
            'journal',
            'category',
            'files',
            'reviews.reviewer',
            'reviews.attachments',
            'user'
        ]);

        $assignedManuscriptsList = $user->editorAssignedManuscripts()->latest()->get();

        return view('editor.workflow.evaluation', compact('manuscript', 'assignedManuscriptsList'));
    }

    public function recommendationsIndex()
    {
        /** @var User $user */
        $user = Auth::user();

        $recommendations = DB::table('editorial_feedbacks')
            ->join('manuscripts', 'editorial_feedbacks.manuscript_id', '=', 'manuscripts.id')
            ->leftJoin('users as authors', 'manuscripts.user_id', '=', 'authors.id')
            ->where('editorial_feedbacks.user_id', $user->id)
            ->select(
                'editorial_feedbacks.*',
                'manuscripts.title as manuscript_title',
                'manuscripts.reference_no',
                'manuscripts.stage as current_stage'
            )
            ->latest('editorial_feedbacks.created_at')
            ->paginate(10);

        return view('editor.recommendations', compact('recommendations'));
    }

    public function storeRecommendation(Request $request, Manuscript $manuscript)
    {
        $request->validate([
            'editor_recommendation' => 'required|in:accept,minor_revision,major_revision,decline',
            'editor_comments' => 'nullable|string',
        ]);

        $stageToSave = $request->input('feedback_stage');

        DB::table('editorial_feedbacks')->insert([
            'manuscript_id' => $manuscript->id,
            'user_id' => Auth::id(),
            'role_type' => 'editor',
            'stage' => $stageToSave, 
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

            $currentRound = $manuscript->current_round ?? 1;
            $nextRound = $currentRound + 1;

            $manuscript->update([
                'stage' => 'peer_review',
                'current_round' => $nextRound
            ]);

            foreach ($request->selected_files as $fileId) {
                $originalFile = \App\Models\ManuscriptFile::find($fileId);
                if ($originalFile) {
                    $newFileEntry = $originalFile->replicate(); 
                    $newFileEntry->round_assigned = $nextRound; 
                    $newFileEntry->is_selected = true;          
                    $newFileEntry->save();                      
                }
            }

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
        $manuscript->increment('current_round');

        $manuscript->update([
            'stage' => 'peer_review'
        ]);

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