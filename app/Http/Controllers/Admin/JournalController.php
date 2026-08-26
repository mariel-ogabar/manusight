<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class JournalController extends Controller
{
    public function store(Request $request)
    {
        // 1. Validation (Ensuring all required fields are present)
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
            'eic_id' => 'nullable|exists:users,id',
            'twg_coordinator_id' => 'nullable|exists:users,id',
            
            'terms_and_publication_agreement' => 'nullable|string',
            'reviewer_guidelines' => 'nullable|string',
        ]);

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

    public function update(Request $request, Journal $journal)
    {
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
            'eic_id' => 'nullable|exists:users,id',
            'twg_coordinator_id' => 'nullable|exists:users,id',
            'terms_and_publication_agreement' => 'nullable|string',
            'reviewer_guidelines' => 'nullable|string',
        ]);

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
