<?php

namespace App\Http\Controllers\Eic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Eic\UpdateJournalRequest as EicUpdateJournalRequest;
use App\Models\Journal;
use App\Models\Manuscript;
use Illuminate\Http\Request;

class JournalController extends Controller
{
    public function index()
    {
        $journals = Journal::where('eic_id', auth()->id())->get();

        return view('eic.journals.index', compact('journals'));
    }

    public function show(Journal $journal)
    {
        $this->authorize('update', $journal);

        return view('eic.journals.show', compact('journal'));
    }

    public function edit(Journal $journal)
    {
        $this->authorize('update', $journal);

        return view('eic.journals.edit', compact('journal'));
    }

    public function update(EicUpdateJournalRequest $request, Journal $journal)
    {
        $this->authorize('update', $journal);

        $validated = $request->validated();

        $validated['is_active'] = $request->has('is_active');

        if ($request->hasFile('cover_image')) {
            $validated['cover_image_path'] = $journal->replaceCoverImage($request->file('cover_image'));
        }

        $journal->update($validated);

        return redirect()
            ->route('eic.journals.index')
            ->with('success', 'Journal updated successfully!');
    }

    /**
     * List manuscripts submitted to a single journal, so an EIC who
     * oversees multiple journals never sees manuscripts mixed together
     * across journals.
     */
    public function manuscripts(Request $request, Journal $journal)
    {
        $this->authorize('update', $journal);

        $query = Manuscript::where('journal_id', $journal->id)
            ->with(['user', 'journal', 'feedbacks'])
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

        // Stage counters for this journal, unaffected by the search/stage
        // filters above so the cards always reflect the journal's full
        // totals (mirrors eic/dashboard.blade.php's bucketing).
        $baseCounts = Manuscript::where('journal_id', $journal->id);

        $totalCount = (clone $baseCounts)->count();
        $awaitingAssessmentCount = (clone $baseCounts)->where('stage', 'initial_assessment')->count();
        $productionCount = (clone $baseCounts)->whereIn('stage', ['production', 'twg_endorsement'])->count();
        $publishedCount = (clone $baseCounts)->where('stage', 'publication')->count();

        return view('eic.journals.manuscripts', compact(
            'journal',
            'manuscripts',
            'totalCount',
            'awaitingAssessmentCount',
            'productionCount',
            'publishedCount'
        ));
    }

    /**
     * Display staff assigned to manuscripts under this journal.
     */
    public function staff(Journal $journal)
    {
        $this->authorize('update', $journal);

        $editors = $journal->activeEditors();
        $copyeditors = $journal->activeCopyeditors();
        $typesetters = $journal->activeTypesetters();
        $reviewers = $journal->activeReviewers();
        $twgCoordinator = $journal->twgCoordinator;

        return view('journals.staff-view', compact(
            'journal',
            'editors',
            'copyeditors',
            'typesetters',
            'reviewers',
            'twgCoordinator'
        ) + ['backRoute' => 'eic.journals.show']);
    }
}