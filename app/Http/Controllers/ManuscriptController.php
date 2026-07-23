<?php

namespace App\Http\Controllers;

use App\Models\Manuscript;
use App\Models\Journal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Enums\ManuscriptStatus;
use Illuminate\Support\Facades\Auth;

class ManuscriptController extends Controller
{
    public function dashboard()
    {
        $manuscripts = Manuscript::with(['user', 'journal'])->latest()->get();

        return view('eic.dashboard', compact('manuscripts'));
    }
    public function store(Request $request)
    {
        // 1. Validate all step inputs
        $validated = $request->validate([
            'journal_id' => 'required|exists:journals,id',
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'abstract' => 'required|string',
            'page_count' => 'required|integer',
            'keywords' => 'required|array',
            'co_authors' => 'nullable|array',
            'manuscript_file' => 'required|file|mimes:pdf,docx|max:25600',
            'cover_letter' => 'nullable|file|mimes:pdf,docx|max:5120',
            'supplementary_file' => 'nullable|file|mimes:pdf,docx,zip|max:51200',
        ], [
            'title.required' => 'The title field is required.',
            'abstract.required' => 'The abstract field is required.',
            'page_count.required' => 'The page count field is required.',
            'keywords.required' => 'Please provide at least one keyword.',
            'manuscript_file.required' => 'Please upload the main manuscript file.',
        ]);

        // Use a database transaction to ensure everything saves safely
        DB::transaction(function () use ($request) {
            $journal = Journal::findOrFail($request->journal_id);

            // Uses the EIC configuration: prefix + year + padded start number + count
            $latestCount = Manuscript::where('journal_id', $journal->id)->count();
            $nextNumber = $journal->ref_start_number + $latestCount;
            $formattedNumber = str_pad($nextNumber, $journal->ref_digits, '0', STR_PAD_LEFT);

            $referenceNumber = "{$journal->ref_prefix}-{$journal->ref_year}-{$formattedNumber}";

            // Create the main manuscript record
            $manuscript = Manuscript::create([
                'user_id' => Auth::id(),
                'journal_id' => $journal->id,
                'reference_no' => $referenceNumber,
                'title' => $request->title,
                'subtitle' => $request->subtitle,
                'abstract' => $request->abstract,
                'page_count' => $request->page_count,
                'stage' => ManuscriptStatus::SUBMISSION,
            ]);

            // Save Keywords
            if ($request->has('keywords')) {
                foreach ($request->keywords as $keyword) {
                    $manuscript->keywords()->create(['keyword' => $keyword]);
                }
            }

            // Save Co-Authors
            if ($request->has('co_authors')) {
                foreach ($request->co_authors as $coAuthor) {
                    if (!empty($coAuthor['name'])) {
                        $manuscript->coAuthors()->create($coAuthor);
                    }
                }
            }

            // Save Main Manuscript File
            if ($request->hasFile('manuscript_file')) {
                $path = $request->file('manuscript_file')->store('manuscripts', 'public');
                $manuscript->files()->create([
                    'file_path' => $path,
                    'file_type' => 'manuscript',
                    'version' => 1,
                ]);
            }

            // Save Cover Letter (if uploaded)
            if ($request->hasFile('cover_letter')) {
                $path = $request->file('cover_letter')->store('cover_letters', 'public');
                $manuscript->files()->create([
                    'file_path' => $path,
                    'file_type' => 'cover_letter',
                    'version' => 1,
                ]);
            }

            // Save Supplementary File (if uploaded)
            if ($request->hasFile('supplementary_file')) {
                $path = $request->file('supplementary_file')->store('supplementary_files', 'public');
                $manuscript->files()->create([
                    'file_path' => $path,
                    'file_type' => 'supplementary',
                    'version' => 1,
                ]);
            }
        });

        return redirect()->route('dashboard')->with('success', 'Manuscript submitted successfully!');
    }
}
