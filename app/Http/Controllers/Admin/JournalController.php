<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreJournalRequest;
use App\Http\Requests\Admin\UpdateJournalRequest;
use App\Models\Journal;
use App\Models\SubjectArea;
use App\Models\User;

class JournalController extends Controller
{
    public function store(StoreJournalRequest $request)
    {
        // 1. Validation already handled by StoreJournalRequest
        $validated = $request->validated();

        // 2. Handle File Upload
        if ($request->hasFile('cover_image')) {
            $validated['cover_image_path'] = (new Journal())->replaceCoverImage($request->file('cover_image'));
        }

        // 3. Create the Journal
        $journal = Journal::create($validated);

        $journal->subjectAreas()->sync($request->input('subject_areas', []));

        return redirect()->route('publication-director.journals.index')->with('success', 'Journal configured successfully!');
    }

    public function create()
    {
        $eicUsers = User::role('eic')->get();

        $twgUsers = User::role('twg_coordinator')->get();
        $subjectAreas = SubjectArea::all();

        return view('publication-director.journals.create', compact('eicUsers', 'twgUsers', 'subjectAreas'));
    }

    public function index()
    {
        $journals = Journal::all();
        return view('publication-director.journals.index', compact('journals'));
    }

    public function show(Journal $journal)
    {
        return view('publication-director.journals.show', compact('journal'));
    }

    /**
     * Display staff currently assigned to manuscripts under this journal.
     * Same read-only view as Eic\JournalController::staff() — PD is
     * unrestricted (no policy check), unlike the EIC version which is
     * scoped to journals that EIC owns.
     */
    public function staff(Journal $journal)
    {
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
        ) + ['backRoute' => 'publication-director.journals.show']);
    }

    public function edit(Journal $journal)
    {
        $eicUsers = User::role('eic')->get();

        $twgUsers = User::role('twg_coordinator')->get();
        $subjectAreas = SubjectArea::all();

        return view('publication-director.journals.edit', compact('journal', 'eicUsers', 'twgUsers', 'subjectAreas'));
    }

    public function update(UpdateJournalRequest $request, Journal $journal)
    {
        $validated = $request->validated();

        $validated['is_active'] = $request->has('is_active');

        if ($request->hasFile('cover_image')) {
            $validated['cover_image_path'] = $journal->replaceCoverImage($request->file('cover_image'));
        }

        $journal->update($validated);
        $journal->subjectAreas()->sync($request->input('subject_areas', []));
        return redirect()->route('publication-director.journals.index')->with('success', 'Journal updated successfully!');
    }
}