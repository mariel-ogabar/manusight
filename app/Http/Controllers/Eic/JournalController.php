<?php

namespace App\Http\Controllers\Eic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Eic\UpdateJournalRequest as EicUpdateJournalRequest;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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
            if ($journal->cover_image_path) {
                Storage::disk('public')->delete($journal->cover_image_path);
            }

            $path = $request->file('cover_image')
                ->store('journal_covers', 'public');

            $validated['cover_image_path'] = $path;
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

        $manuscriptIds = $journal->manuscripts()->pluck('id');

        $editors = User::whereIn(
            'id',
            Manuscript::whereIn('id', $manuscriptIds)
                ->pluck('assigned_editor_id')
                ->filter()
                ->unique()
        )->get();

        $copyeditors = User::whereIn(
            'id',
            Manuscript::whereIn('id', $manuscriptIds)
                ->pluck('assigned_copyeditor_id')
                ->filter()
                ->unique()
        )->get();

        $typesetters = User::whereIn(
            'id',
            Manuscript::whereIn('id', $manuscriptIds)
                ->pluck('assigned_typesetter_id')
                ->filter()
                ->unique()
        )->get();

        $reviewerIds = DB::table('manuscript_reviewer')
            ->whereIn('manuscript_id', $manuscriptIds)
            ->pluck('reviewer_id')
            ->unique();

        $reviewers = User::whereIn('id', $reviewerIds)->get();

        return view('eic.journals.staff', compact(
            'journal',
            'editors',
            'copyeditors',
            'typesetters',
            'reviewers'
        ));
    }
}