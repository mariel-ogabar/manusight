<?php

namespace App\Http\Controllers\Editor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\Manuscript;
use App\Models\User;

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
    public function show(Manuscript $manuscript, $stage = null)
    {
        /** @var User $user */
        $user = Auth::user();
        if ($manuscript->assigned_editor_id !== $user->id && !$user->hasRole('admin')) {
            abort(403, 'Unauthorized access to this manuscript workflow.');
        }

        $manuscript->load([
            'journal', 
            'files' => function($query) {
                $query->where('is_selected', true);
            },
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

        return User::whereHas('role', function($q) {
            $q->where('role_name', 'reviewer');
        })
        ->with(['reviewerExpertises'])
        ->get()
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
                $reviewer->notify(new \App\Notifications\ManuscriptNotification(
                    "You have been invited to review manuscript: {$manuscript->reference_no} ({$manuscript->title}).",
                    route('reviewer.manuscripts.show', ['manuscript' => $manuscript->id, 'stage' => 'invitation'])
                ));
            }
        }

        return redirect()->route('editor.manuscripts.stage', [$manuscript, 'peer_review_progress'])
                         ->with('success', 'Reviewers successfully assigned and notified.');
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

        // Suriin kung nakapag-submit na ang editor para hindi na maulit
        $existingFeedback = DB::table('editorial_feedbacks')
            ->where('manuscript_id', $manuscript->id)
            ->where('user_id', Auth::id())
            ->where('stage', 'editor_recommendation')
            ->first();

        if ($existingFeedback) {
            return redirect()->back()->with('error', 'You have already submitted your recommendation. It can no longer be modified.');
        }

        // I-save sa editorial_feedbacks table gamit ang tamang columns mula sa database mo
        DB::table('editorial_feedbacks')->insert([
            'manuscript_id' => $manuscript->id,
            'user_id' => Auth::id(),
            'role_type' => 'editor',
            'stage' => 'editor_recommendation', // Narerekord kung saang stage
            'recommendation' => $request->editor_recommendation,
            'remarks' => $request->editor_comments,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('editor.manuscripts.stage', [$manuscript, 'editor_recommendation'])
                         ->with('success', 'Editor recommendation successfully submitted to the Editor-in-Chief.');
    }
}