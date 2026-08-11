<?php

namespace App\Http\Controllers\Editor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

        // I-load ang journal, files (na pinili ng EIC gamit ang is_selected), feedbacks, at reviewers
        $manuscript->load([
            'journal', 
            'files' => function($query) {
                $query->where('is_selected', true);
            },
            'feedbacks', 
            'user', 
            'assignedEditor', 
            'reviewers'
        ]);

        // Kunin ang recommended reviewers gamit ang hiwalay na function sa ibaba
        $recommendedReviewers = $this->getReviewerRecommendations($manuscript);


        $assignedReviewerIds = $manuscript->reviewers->pluck('id')->toArray();

        $stage = $stage ?? 'reviewer-assignment';
        $viewName = "editor.workflow.{$stage}";

        if (!view()->exists($viewName)) {
            $viewName = "editor.workflow.reviewer-assignment";
        }

        return view($viewName, compact('manuscript', 'stage', 'recommendedReviewers', 'assignedReviewerIds'));
    }

    /**
     * Hiwalay na function para sa Reviewer Recommendation Algorithm
     */
    private function getReviewerRecommendations(Manuscript $manuscript)
    {
        $manuscriptKeywords = $manuscript->keywords->pluck('keyword')->toArray();

        return User::whereHas('role', function($q) {
            $q->where('role_name', 'reviewer');
        })
        ->with(['reviewerExpertises'])
        ->get()
        ->map(function($reviewer) use ($manuscriptKeywords) {
            // Bilangin ang active workload nang direkta gamit ang DB query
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
            'reviewer_ids' => 'required|array|min:1',
            'reviewer_ids.*' => 'exists:users,id',
        ]);

        $manuscript->reviewers()->sync($request->reviewer_ids);

        foreach ($request->reviewer_ids as $reviewerId) {
            $reviewer = User::find($reviewerId);
            if ($reviewer) {
                $reviewer->notify(new \App\Notifications\ManuscriptNotification(
                    "You have been invited to review manuscript: {$manuscript->reference_no} ({$manuscript->title}).",
                    route('reviewer.manuscripts.show', $manuscript->id)
                ));
            }
        }

        return redirect()->route('editor.manuscripts.stage', [$manuscript, 'peer_review_progress'])
                         ->with('success', 'Reviewers successfully assigned and notified.');
    }
}