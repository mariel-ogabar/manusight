<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Journal;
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
        ]);

        // 2. Handle File Upload
        if ($request->hasFile('cover_image')) {
            // Stores the image in storage/app/public/journal_covers/
            $path = $request->file('cover_image')->store('journal_covers', 'public');
            $validated['cover_image_path'] = $path;
        }

        // 3. Create the Journal
        Journal::create($validated);

        return redirect()->route('journals.index')->with('success', 'Journal configured successfully!');
    }

    public function create()
    {
        return view('eic.journals.create');
    }

    public function index()
    {
        $journals = Journal::all();
        return view('eic.journals.index', compact('journals'));
    }
}
