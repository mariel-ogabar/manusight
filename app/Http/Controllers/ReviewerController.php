<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Manuscript;

class ReviewerController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        // Direktang kunin ang mga manuscripts gamit ang Query Builder kasama ang pivot data
        $query = DB::table('manuscript_reviewer')
            ->join('manuscripts', 'manuscript_reviewer.manuscript_id', '=', 'manuscripts.id')
            ->leftJoin('journals', 'manuscripts.journal_id', '=', 'journals.id')
            ->leftJoin('users as authors', 'manuscripts.user_id', '=', 'authors.id')
            ->where('manuscript_reviewer.reviewer_id', $user->id)
            ->select(
                'manuscripts.*',
                'manuscript_reviewer.status as status',
                'manuscript_reviewer.response_due_date',
                'manuscript_reviewer.review_due_date',
                'manuscripts.id as manuscript_id',
                'journals.title as journal_title',
                'authors.first_name as author_first_name',
                'authors.last_name as author_last_name'
            );

        // Search filter
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function($q) use ($search) {
                $q->where('manuscripts.title', 'like', "%{$search}%")
                  ->orWhere('manuscripts.reference_no', 'like', "%{$search}%");
            });
        }

        // Status filter
        if ($request->filled('status')) {
            $query->where('manuscript_reviewer.status', $request->input('status'));
        }

        $list = $query->get();

        // Metric counts gamit ang diretsong DB table query para sigurado
        $baseCountQuery = DB::table('manuscript_reviewer')->where('reviewer_id', $user->id);
        
        $totalAssignedCount = (clone $baseCountQuery)->count();
        $pendingInvitationsCount = (clone $baseCountQuery)->where('status', 'invited')->count();
        $inProgressCount = (clone $baseCountQuery)->where('status', 'in_progress')->count();
        $completedReviewsCount = (clone $baseCountQuery)->whereIn('status', ['completed', 'review_submitted'])->count();
        $declinedReviewsCount = (clone $baseCountQuery)->where('status', 'declined')->count();

        return view('reviewer.dashboard', compact(
            'list', 
            'totalAssignedCount', 
            'pendingInvitationsCount', 
            'inProgressCount', 
            'completedReviewsCount',
            'declinedReviewsCount'
        ));
    }

    public function show(Manuscript $manuscript, $stage = null)
    {
        $user = Auth::user();

        $pivotData = DB::table('manuscript_reviewer')
            ->where('reviewer_id', $user->id)
            ->where('manuscript_id', $manuscript->id)
            ->first();

        if (!$pivotData) {
            return redirect()->route('reviewer.dashboard')->with('error', 'You are not assigned to this manuscript.');
        }

        $reviewStatus = $pivotData->status ?? 'invited';

        if (!$stage) {
            if ($reviewStatus === 'in_progress') {
                $stage = 'guidelines';
            } else {
                $stage = 'invitation';
            }
        }

        $manuscript->load([
            'journal',
            'files' => function($query) {
                $query->where('is_selected', true);
            },
            'user'
        ]);

        $viewName = "reviewer.workflow.{$stage}";

        if (!view()->exists($viewName)) {
            $viewName = "reviewer.workflow.invitation";
        }

        return view($viewName, compact('manuscript', 'pivotData', 'stage'));
    }

    public function storeResponse(Request $request, Manuscript $manuscript)
    {
        $request->validate([
            'decision' => 'required|in:accept,decline',
            'message' => 'nullable|string',
        ]);

        $user = Auth::user();
        $status = $request->decision === 'accept' ? 'in_progress' : 'declined';

        $manuscript->reviewers()->updateExistingPivot($user->id, [
            'status' => $status,
            'response_date' => now(),
        ]);

        if ($request->decision === 'accept') {
            return redirect()->route('reviewer.manuscripts.show', [$manuscript, 'guidelines'])
                             ->with('success', 'Review invitation accepted. Please read the review guidelines.');
        }

        return redirect()->route('reviewer.dashboard')
                         ->with('success', 'Review invitation declined successfully.');
    }
}