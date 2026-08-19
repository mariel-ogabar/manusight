<?php

namespace App\Http\Controllers\Editor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\Manuscript;
use App\Models\User;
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

    public function show(Manuscript $manuscript, $stage = null)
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

        $recommendedReviewers = $this->getReviewerRecommendations($manuscript)
            ->filter(function($reviewer) {
                return !is_null($reviewer->password);
            });

        $assignedReviewerIds = $manuscript->reviewers->pluck('id')->toArray();

        $stage = $stage ?? 'reviewer-assignment';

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

        return view($viewName, compact('manuscript', 'stage', 'recommendedReviewers', 'assignedReviewerIds'));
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

        $syncData = [];
        foreach ($request->reviewer_ids as $reviewerId) {
            $syncData[$reviewerId] = [
                'status' => 'invited',
                'review_type' => $request->review_type,
                'date_invited' => now(),
                'response_due_date' => $request->response_due_date,
                'review_due_date' => $request->review_due_date,
            ];
        }

        $manuscript->reviewers()->sync($syncData);

        foreach ($request->reviewer_ids as $reviewerId) {
            $reviewer = User::find($reviewerId);
            if ($reviewer) {
                $reviewer->notify(new ManuscriptNotification(
                    "You have been invited to review manuscript: {$manuscript->reference_no} ({$manuscript->title}).",
                    route('reviewer.manuscripts.show', $manuscript->id)
                ));
            }
        }

        return redirect()->route('editor.manuscripts.stage', [$manuscript, 'peer_review_progress'])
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

        $existingFeedback = DB::table('editorial_feedbacks')
            ->where('manuscript_id', $manuscript->id)
            ->where('user_id', Auth::id())
            ->where('stage', $stageToSave)
            ->first();

        if ($existingFeedback) {
            return redirect()->back()->with('error', 'You have already submitted your recommendation. It can no longer be modified.');
        }

        DB::table('editorial_feedbacks')->insert([
            'manuscript_id' => $manuscript->id,
            'user_id' => Auth::id(),
            'role_type' => 'editor',
            'stage' => $stageToSave, 
            'recommendation' => $request->editor_recommendation,
            'remarks' => $request->editor_comments,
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

            $manuscript->files()->update(['is_selected' => false]);
            $manuscript->files()->whereIn('id', $request->selected_files)->update(['is_selected' => true]);

            DB::table('editorial_feedbacks')->insert([
                'manuscript_id' => $manuscript->id,
                'user_id' => Auth::id(),
                'role_type' => 'editor',
                'stage' => 'revision_action',
                'recommendation' => 'second_round_review',
                'round' => $currentRound,
                'remarks' => $request->editor_comments ?? 'Editor initiated a new peer review round.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return redirect()->route('editor.manuscripts.stage', [$manuscript, 'reviewer_assignment'])
                           ->with('success', "Round {$nextRound} initiated. Selected files are queued. You may now assign reviewers.");
        }
    }
}