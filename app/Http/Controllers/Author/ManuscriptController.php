<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Models\Manuscript;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Notifications\ManuscriptNotification;
use App\Models\ManuscriptFile;

class ManuscriptController extends Controller
{
    public function store(Request $request)
    {
        // 1. Validate all step inputs with strict MIME types support
        $validated = $request->validate([
            'journal_id' => 'required|exists:journals,id',
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'abstract' => 'required|string',
            'page_count' => 'required|integer',
            'keywords' => 'required|array',
            'co_authors' => 'nullable|array',
            'manuscript_file' => 'required|file|mimes:pdf,docx,doc|mimetypes:application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/msword,application/zip|max:25600',
            'cover_letter' => 'nullable|file|mimes:pdf,docx,doc|mimetypes:application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/msword,application/zip|max:5120',
            'supplementary_file' => 'nullable|file|mimes:pdf,docx,doc|mimetypes:application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/msword,application/zip|max:51200',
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

            // Helper function to handle upload, storage, and LibreOffice DOCX-to-PDF conversion
            $processFile = function($uploadedFile, $folder) {
                $extension = strtolower($uploadedFile->getClientOriginalExtension());

                $originalName = $uploadedFile->getClientOriginalName();
                
                $originalPath = $uploadedFile->store($folder, 'public');
                $pdfPreviewPath = $extension === 'pdf'
                    ? $originalPath
                    : null;

                if (in_array($extension, ['docx', 'doc'])) {
                    $pdfFileName = pathinfo($originalPath, PATHINFO_FILENAME) . '.pdf';
                    $outputDir = Storage::disk('public')->path('manuscripts/previews');
                    
                    if (!file_exists($outputDir)) {
                        mkdir($outputDir, 0777, true);
                    }

                    $inputFullPath = Storage::disk('public')->path($originalPath);
                    $sofficePath = env(
                        'LIBREOFFICE_PATH',
                        '/usr/bin/soffice'
                    );

                    if (file_exists($sofficePath)) {
                        // @ symbol to suppress errors, allowing code to proceed even if conversion hits a snag
                        @exec("$sofficePath --headless --convert-to pdf " . escapeshellarg($inputFullPath) . " --outdir " . escapeshellarg($outputDir));

                        if (Storage::disk('public')->exists('manuscripts/previews/' . $pdfFileName)) {
                            $pdfPreviewPath = 'manuscripts/previews/' . $pdfFileName;
                        }
                    }
                }

                return [
                    'file_path' => $originalPath,
                    'pdf_preview_path' => $pdfPreviewPath,
                    'original_name' => $originalName,
                ];
            };


            // Save Main Manuscript File
            if ($request->hasFile('manuscript_file')) {
                $fileData = $processFile($request->file('manuscript_file'), 'manuscripts');
                $manuscript->files()->create([
                    'file_path' => $fileData['file_path'],
                    'pdf_preview_path' => $fileData['pdf_preview_path'],
                    'original_name' => $fileData['original_name'],
                    'file_type' => 'manuscript',
                    'version' => 1,
                ]);
            }

            // Save Cover Letter (if uploaded)
            if ($request->hasFile('cover_letter')) {
                $fileData = $processFile($request->file('cover_letter'), 'cover_letters');
                $manuscript->files()->create([
                    'file_path' => $fileData['file_path'],
                    'pdf_preview_path' => $fileData['pdf_preview_path'],
                    'original_name' => $fileData['original_name'],
                    'file_type' => 'cover_letter',
                    'version' => 1,
                ]);
            }

            // Save Supplementary File (if uploaded)
            if ($request->hasFile('supplementary_file')) {
                $fileData = $processFile($request->file('supplementary_file'), 'supplementary_files');
                $manuscript->files()->create([
                    'file_path' => $fileData['file_path'],
                    'pdf_preview_path' => $fileData['pdf_preview_path'],
                    'original_name' => $fileData['original_name'],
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
            'files' => ['required', 'array', 'min:1'],

            'files.*.file_type' => [
                'required',
                'string',
                'in:manuscript,supplementary,cover_letter',
            ],

            'files.*.file' => [
                'required',
                'file',
                'mimes:pdf,docx,doc,xlsx,xls,png,jpg,jpeg',
                'mimetypes:application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/msword,application/zip,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,image/png,image/jpeg',
                'max:51200',
            ],
        ]);

        foreach ($request->file('files') as $index => $uploadedData) {
            $fileType = $request->input("files.{$index}.file_type");
            $fileObj = $uploadedData['file'];
            $extension = strtolower($fileObj->getClientOriginalExtension());

            $revisionCount = $manuscript->files()
                ->where('file_type', $fileType)
                ->where('version', '>', 1)
                ->count();

            $latestVersion = $manuscript->files()
                ->where('file_type', $fileType)
                ->max('version') ?? 0;

            $newVersion = $latestVersion + 1;

            $originalFullName = $fileObj->getClientOriginalName();
            $nameWithoutExt = pathinfo($originalFullName, PATHINFO_FILENAME);

            if ($revisionCount === 0) {
                $customOriginalName = $nameWithoutExt . '-Revised.' . $extension;
            } else {
                $customOriginalName = $nameWithoutExt . '-Revised-' . ($revisionCount + 1) . '.' . $extension;
            }

            $folder = $fileType === 'supplementary' ? 'supplementary_files' : ($fileType === 'cover_letter' ? 'cover_letters' : 'manuscripts');
            $filePath = $fileObj->store($folder, 'public');
            $pdfPreviewPath = $extension === 'pdf'
                ? $filePath
                : null;

            if (in_array($extension, ['docx', 'doc'])) {
                $pdfFileName = pathinfo($filePath, PATHINFO_FILENAME) . '.pdf';
                $outputDir = Storage::disk('public')->path('manuscripts/previews');
                
                if (!file_exists($outputDir)) {
                    mkdir($outputDir, 0777, true);
                }

                $inputFullPath = Storage::disk('public')->path($filePath);
                $sofficePath = env(
                    'LIBREOFFICE_PATH',
                    '/usr/bin/soffice'
                );

                if (file_exists($sofficePath)) {
                    exec("$sofficePath --headless --convert-to pdf " . escapeshellarg($inputFullPath) . " --outdir " . escapeshellarg($outputDir));

                    if (Storage::disk('public')->exists('manuscripts/previews/' . $pdfFileName)) {
                        $pdfPreviewPath = 'manuscripts/previews/' . $pdfFileName;
                    }
                }
            }

            ManuscriptFile::create([
                'manuscript_id' => $manuscript->id,
                'file_path' => $filePath,
                'file_type' => $fileType,
                'pdf_preview_path' => $pdfPreviewPath,
                'original_name' => $customOriginalName,
                'version' => $newVersion,
            ]);
        }

        $manuscript->update([
            'stage' => 'initial_assessment' 
        ]);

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