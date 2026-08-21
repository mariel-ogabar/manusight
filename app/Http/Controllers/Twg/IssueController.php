<?php

namespace App\Http\Controllers\Twg;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Manuscript;
use App\Models\ManuscriptIssue;

class IssueController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        $manuscriptIds = Manuscript::whereHas('journal', function ($q) use ($user) {
            $q->where('twg_coordinator_id', $user->id);
        })->pluck('id');

        $query = ManuscriptIssue::whereIn('manuscript_id', $manuscriptIds)
            ->with('manuscript')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $issues = $query->get();

        return view('twg.issues.index', compact('issues'));
    }

    public function create()
    {
        $user = Auth::user();
        
        // Kunin ang mga manuscripts para mapagpilian sa paggawa ng issue
        $manuscripts = Manuscript::whereHas('journal', function ($q) use ($user) {
            $q->where('twg_coordinator_id', $user->id);
        })->get();

        return view('twg.issues.create', compact('manuscripts'));
    }

    public function store(Request $request, Manuscript $manuscript)
    {
        $request->validate([
            'title'       => 'required|string|max:255',
            'stage'       => 'required|string',
            'priority'    => 'required|in:low,medium,high',
            'description' => 'nullable|string',
        ]);

        $manuscript->issues()->create([
            'raised_by'   => Auth::id(),
            'stage'       => $request->stage,
            'title'       => $request->title,
            'description' => $request->description,
            'priority'    => $request->priority,
        ]);

        return back()->with('success', 'Issue logged.');
    }

    public function updateStatus(Request $request, ManuscriptIssue $issue)
    {
        $request->validate(['status' => 'required|in:open,in_progress,resolved']);

        $issue->update([
            'status' => $request->status,
            'resolved_at' => $request->status === 'resolved' ? now() : null,
        ]);

        return back()->with('success', 'Issue status updated.');
    }
}