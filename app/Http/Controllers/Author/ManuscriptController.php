<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Models\Manuscript;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Enums\ManuscriptStatus;
use Illuminate\Support\Facades\Auth;
use App\Notifications\ManuscriptNotification;

class ManuscriptController extends Controller
{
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
        
        /** @var Manuscript $manuscript */
        DB::transaction(function () use ($request, &$manuscript) {
            $journal = Journal::findOrFail($request->journal_id);

            // Uses the EIC configuration: prefix + year + padded start number + count
           $latestManuscript = Manuscript::where('journal_id', $journal->id)->latest('id')->first();
            
            if ($latestManuscript && preg_match('/-(\d+)$/', $latestManuscript->reference_no, $matches)) {
                $nextNumber = intval($matches[1]) + 1;
            } else {
                $nextNumber = $journal->ref_start_number;
            }

            do {
                $formattedNumber = str_pad($nextNumber, $journal->ref_digits, '0', STR_PAD_LEFT);
                $referenceNumber = "{$journal->ref_prefix}-{$journal->ref_year}-{$formattedNumber}";
                
                $exists = Manuscript::where('reference_no', $referenceNumber)->exists();
                if ($exists) {
                    $nextNumber++;
                }
            } while ($exists);

            // Create the main manuscript record
            $manuscript = Manuscript::create([
                'user_id' => Auth::id(),
                'journal_id' => $journal->id,
                'reference_no' => $referenceNumber,
                'title' => $request->title,
                'subtitle' => $request->subtitle,
                'abstract' => $request->abstract,
                'page_count' => $request->page_count,
                'stage' => 'initial_assessment',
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

            // Notify the EIC of the new submission
            if ($manuscript) {
                $eics = User::whereHas('role', function ($query) {
                    $query->where('role_name', 'eic');
                })->get();

                foreach ($eics as $eic) {
                    $eic->notify(new ManuscriptNotification(
                        "New Submission: A new manuscript ({$manuscript->reference_no}) - \"{$manuscript->title}\" has been submitted and requires your initial assessment.",
                        route('eic.manuscripts.stage', [$manuscript, $manuscript->stage])
                    ));
                }
            }

        });

        return redirect()->route('author.manuscripts.stage', [
            'manuscript' => $manuscript->id, 
            'stage' => $manuscript->stage
        ])->with('success', 'Manuscript submitted successfully!');
    }

    public function storeRevision(Request $request, Manuscript $manuscript)
    {
        if ($manuscript->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'files' => 'required|array|min:1',
            'files.*.file_type' => 'required|string|in:manuscript,supplementary,cover_letter',
            'files.*.file' => 'required|file|mimes:pdf,docx,zip,png,jpg|max:51200',
        ]);

        foreach ($request->file('files') as $index => $uploadedData) {
            $fileType = $request->input("files.{$index}.file_type");
            $fileObj = $uploadedData['file'];

            // Kunin ang pinakamataas na version para sa partikular na file type na ito
            $latestVersion = $manuscript->files()
                ->where('file_type', $fileType)
                ->max('version') ?? 0;

            $newVersion = $latestVersion + 1;

            $folder = $fileType === 'supplementary' ? 'supplementary_files' : ($fileType === 'cover_letter' ? 'cover_letters' : 'manuscripts');
            $filePath = $fileObj->store($folder, 'public');

            \App\Models\ManuscriptFile::create([
                'manuscript_id' => $manuscript->id,
                'file_path' => $filePath,
                'file_type' => $fileType,
                'version' => $newVersion,
            ]);
        }

        $manuscript->update([
            'stage' => 'initial_assessment' 
        ]);

        // Notifications...
        $eics = User::whereHas('role', function ($query) {
            $query->where('role_name', 'eic');
        })->get();

        foreach ($eics as $eic) {
            $eic->notify(new ManuscriptNotification(
                "Revision Submitted: The author has submitted revised files for manuscript ({$manuscript->reference_no}).",
                route('eic.manuscripts.stage', [$manuscript, $manuscript->stage])
            ));
        }

        return redirect()->route('author.manuscripts.stage', [
            'manuscript' => $manuscript->id, 
            'stage' => 'initial_assessment'
        ])->with('success', 'Revision files uploaded successfully.');
    }
}
