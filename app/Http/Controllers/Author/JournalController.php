<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class JournalController extends Controller
{
    public function index()
    {
        $journals = Journal::where('is_active', true)
            ->latest()
            ->get();

        return view('author.journals.index', compact('journals'));
    }

    public function show(Journal $journal)
    {
        abort_unless($journal->is_active, 404);

        return view('author.journals.show', compact('journal'));
    }

    /**
     * List the current author's manuscripts, scoped to a single
     * journal, so manuscripts from different journals never mix.
     */
    public function manuscripts(Request $request, Journal $journal)
    {
        $user = Auth::user();

        $query = $user->manuscripts()
            ->where('journal_id', $journal->id)
            ->with(['journal', 'feedbacks'])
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

        $manuscripts = $query->get();

        return view('author.journals.manuscripts', compact('journal', 'manuscripts'));
    }
}