<?php

namespace App\Http\Controllers\Eic;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\User;
use Illuminate\Http\Request;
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
        abort_unless($journal->eic_id === auth()->id(), 403);

        return view('eic.journals.show', compact('journal'));
    }

    public function edit(Journal $journal)
    {
        abort_unless($journal->eic_id === auth()->id(), 403);

        return view('eic.journals.edit', compact('journal'));
    }

    public function update(Request $request, Journal $journal)
    {
        abort_unless($journal->eic_id === auth()->id(), 403);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'abbreviation' => 'required|string|max:100',
            'acronym' => 'required|string|max:20',
            'online_issn' => 'nullable|string|max:50',
            'print_issn' => 'nullable|string|max:50',
            'cover_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'description' => 'required|string',
            'ref_prefix' => 'required|string',
            'ref_year' => 'required|string',
            'ref_digits' => 'required|integer',
            'is_active' => 'boolean',

            'terms_and_publication_agreement' => 'nullable|string',
            'reviewer_guidelines' => 'nullable|string',
        ]);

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
        abort_unless($journal->eic_id === auth()->id(), 403);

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