<?php

namespace App\Http\Controllers\Eic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Eic\UpdateJournalRequest as EicUpdateJournalRequest;
use App\Models\Journal;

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