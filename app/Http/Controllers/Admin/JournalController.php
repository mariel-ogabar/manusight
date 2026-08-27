<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreJournalRequest;
use App\Http\Requests\Admin\UpdateJournalRequest;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class JournalController extends Controller
{
    public function store(StoreJournalRequest $request)
    {
        // 1. Validation already handled by StoreJournalRequest
        $validated = $request->validated();

        // 2. Handle File Upload
        if ($request->hasFile('cover_image')) {
            // Stores the image in storage/app/public/journal_covers/
            $path = $request->file('cover_image')->store('journal_covers', 'public');
            $validated['cover_image_path'] = $path;
        }

        // 3. Create the Journal
        Journal::create($validated);

        return redirect()->route('publication-director.journals.index')->with('success', 'Journal configured successfully!');
    }

    public function create()
    {
        $eicUsers = User::role('eic')->get();

        $twgUsers = User::role('twg_coordinator')->get();

        return view('publication-director.journals.create', compact('eicUsers', 'twgUsers'));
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

    public function edit(Journal $journal)
    {
        $eicUsers = User::role('eic')->get();

        $twgUsers = User::role('twg_coordinator')->get();

        return view('publication-director.journals.edit', compact('journal', 'eicUsers', 'twgUsers'));
    }

    public function update(UpdateJournalRequest $request, Journal $journal)
    {
        $validated = $request->validated();

        $validated['is_active'] = $request->has('is_active');

        if ($request->hasFile('cover_image')) {
            if ($journal->cover_image_path) {
                Storage::disk('public')->delete($journal->cover_image_path);
            }

            $path = $request->file('cover_image')->store('journal_covers', 'public');
            $validated['cover_image_path'] = $path;
        }

        $journal->update($validated);
        return redirect()->route('publication-director.journals.index')->with('success', 'Journal updated successfully!');
    }
}
