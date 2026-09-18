<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Models\Manuscript;
use App\Models\Journal;
use App\Models\User;
use App\Models\MlPrediction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Notifications\ManuscriptNotification;
use App\Models\ManuscriptFile;
use App\Traits\ConvertsDocumentsToPdf;

class ManuscriptController extends Controller
{
    use ConvertsDocumentsToPdf;

    public function store(Request $request)
    {
        // 1. Validate all step inputs with strict MIME types support
        $validated = $request->validate([
            'journal_id' => 'required|exists:journals,id',
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'abstract' => 'required|string',
            'ai_declaration' => 'required|string',
            'acknowledgement' => 'nullable|string',
            'subject_area_id' => 'required|exists:subject_areas,id',
            'page_count' => 'required|integer',
            'keywords' => 'required|array',
            'co_authors' => 'nullable|array',
            'corresponding_author' => 'nullable|string',
            'manuscript_file' => 'required|file|mimes:pdf,docx,doc|mimetypes:application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/msword,application/zip|max:25600',
            'cover_letter' => 'nullable|file|mimes:pdf,docx,doc|mimetypes:application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/msword,application/zip|max:5120',
            'supplementary_file' => 'nullable|file|mimes:pdf,docx,doc|mimetypes:application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/msword,application/zip|max:51200',
        ], [
            'title.required' => 'The title field is required.',
            'abstract.required' => 'The abstract field is required.',
            'ai_declaration.required' => 'The AI Declaration Statement is required.',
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

            // The submission form's radio group covers the primary author
            // ("primary") plus every co-author row (keyed by its co_authors[]
            // index). Anything unrecognized falls back to the primary author
            // being corresponding, matching the form's default-checked radio.
            $correspondingAuthor = (string) $request->input('corresponding_author', 'primary');

            // Create the main manuscript record
            $manuscript = Manuscript::create([
                'user_id' => Auth::id(),
                'primary_author_is_corresponding' => $correspondingAuthor === 'primary',
                'journal_id' => $journal->id,
                'reference_no' => $referenceNumber,
                'title' => $request->title,
                'subtitle' => $request->subtitle,
                'abstract' => $request->abstract,
                'ai_declaration' => $request->ai_declaration,
                'acknowledgement' => $request->acknowledgement,
                'subject_area_id' => $request->subject_area_id,
                'page_count' => $request->page_count,
                'stage' => 'initial_assessment',
            ]);

            // RF-1 log entry — snapshotting the computable features now, at
            // the real start of Initial Assessment, so the value used for
            // training later matches what was actually true at that moment
            // — not recomputed after the fact from a possibly-changed
            // workload. eic_workload/avg_eic_duration are only meaningful
            // if the journal has an EIC assigned. Once the row is created,
            // MlPredictionService calls the FastAPI /predict endpoint to
            // fill in predicted_days — if that call fails or the service
            // is offline, the row just stays a null placeholder.
            if ($journal->eic_id) {
                $eicWorkload = Manuscript::where('stage', 'initial_assessment')
                    ->whereHas('journal', fn ($q) => $q->where('eic_id', $journal->eic_id))
                    ->count();

                $avgEicDuration = Manuscript::whereHas('journal', fn ($q) => $q->where('eic_id', $journal->eic_id))
                    ->whereNotNull('actual_initial_assessment_days')
                    ->avg('actual_initial_assessment_days');

                $prediction = MlPrediction::create([
                    'manuscript_id' => $manuscript->id,
                    'stage' => 'initial_assessment',
                    'model_version' => MlPrediction::RF1_MODEL_VERSION,
                    'input_features' => [
                        'subject_area' => $manuscript->subjectArea->name ?? null,
                        'eic_workload' => $eicWorkload,
                        'avg_eic_duration' => $avgEicDuration,
                    ],
                ]);

                app(\App\Services\MlPredictionService::class)->predictInitialAssessment($prediction);
            }

            // RF-4 Production early estimate
            $productionPrediction = MlPrediction::create([
                'manuscript_id' => $manuscript->id,
                'stage' => 'production',
                'model_version' => 'rf4_early_v1',
                'input_features' => [
                    'subject_area' => $manuscript->subjectArea->name ?? null,
                    'page_count' => $manuscript->page_count,
                ],
            ]);

            app(\App\Services\MlPredictionService::class)->predictProductionEarly($productionPrediction);

            // RF-5 Publication early estimate
            $publicationPrediction = MlPrediction::create([
                'manuscript_id' => $manuscript->id,
                'stage' => 'publication',
                'model_version' => 'rf5_early_v1',
                'input_features' => [
                    'subject_area' => $manuscript->subjectArea->name ?? null,
                    'page_count' => $manuscript->page_count,
                ],
            ]);

            app(\App\Services\MlPredictionService::class)->predictPublicationEarly($publicationPrediction);

            // RF-2 early estimate — fires here, at submission, per the
            // spec: before Initial Assessment, Agreement, or Editor
            // Assignment even happen, using only submission-level
            // features. Deliberately NOT gated on $journal->eic_id like
            // the RF-1 block above, since RF-2 doesn't depend on EIC
            // workload. peer_review_started_at (the actual duration
            // clock) is set separately, later, in
            // EicDashboardController::assignEditor() — this is only the
            // prediction, not the measurement.
            $peerReviewPrediction = MlPrediction::create([
                'manuscript_id' => $manuscript->id,
                'stage' => 'peer_review',
                'model_version' => MlPrediction::RF2_EARLY_MODEL_VERSION,
                'input_features' => [
                    'subject_area' => $manuscript->subjectArea->name ?? null,
                    'page_count' => $manuscript->page_count,
                ],
            ]);

            app(\App\Services\MlPredictionService::class)->predictPeerReviewEarly($peerReviewPrediction);

            // RF-3 speculative early estimate — fires here, at
            // submission, alongside RF-1/RF-2, using only submission-level
            // features. This is speculative in the strongest sense: at
            // this point it isn't even known whether the manuscript will
            // ever enter Revision at all. Not gated on $journal->eic_id
            // for the same reason RF-2's early block isn't. Row lives at
            // stage='revision' so RF-3's recalculation
            // (EicDashboardController::submitFinalDecision()) can find and
            // overwrite this same row rather than creating a second one.
            $revisionPrediction = MlPrediction::create([
                'manuscript_id' => $manuscript->id,
                'stage' => 'revision',
                'model_version' => MlPrediction::RF3_EARLY_MODEL_VERSION,
                'input_features' => [
                    'subject_area' => $manuscript->subjectArea->name ?? null,
                    'page_count' => $manuscript->page_count,
                ],
            ]);

            app(\App\Services\MlPredictionService::class)->predictRevisionEarly($revisionPrediction);

            // Save Keywords
            if ($request->has('keywords')) {
                foreach ($request->keywords as $keyword) {
                    $manuscript->keywords()->create(['keyword' => $keyword]);
                }
            }

            // Save Co-Authors
            if ($request->has('co_authors')) {
                foreach ($request->co_authors as $index => $coAuthor) {
                    if (!empty($coAuthor['name'])) {
                        $manuscript->coAuthors()->create(array_merge($coAuthor, [
                            'is_corresponding' => $correspondingAuthor === (string) $index,
                        ]));
                    }
                }
            }

            // Helper function para i-handle ang upload at PDF conversion
            $processFile = function($uploadedFile, $folder) {
                $originalName = $uploadedFile->getClientOriginalName();
                $originalPath = $uploadedFile->store($folder, 'public');
                $extension = strtolower($uploadedFile->getClientOriginalExtension());
                
                $pdfPreviewPath = ($extension === 'pdf') ? $originalPath : null;

                return [
                    'file_path' => $originalPath,
                    'pdf_preview_path' => $pdfPreviewPath,
                    'original_name' => $originalName,
                ];
            };

            // Save Main Manuscript File (Isang beses na lang dito)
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
                $eics = User::role('eic')->get();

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

    public function create(Request $request)
    {
        $selectedJournalId = $request->query('journal');
        $journals = Journal::with('subjectAreas')->where('is_active', true)->get();
        
        $journal = $selectedJournalId ? Journal::with('subjectAreas')->find($selectedJournalId) : null;
        $initialSubjectAreas = $journal ? $journal->subjectAreas : \App\Models\SubjectArea::all();

        return view('author.submission_form', compact('journals', 'initialSubjectAreas', 'selectedJournalId', 'journal'));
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

            $assignedRound = ($manuscript->stage === 'initial_assessment') ? null : ($manuscript->current_round ?? 1);
            
            ManuscriptFile::create([
                'manuscript_id' => $manuscript->id,
                'file_path' => $filePath,
                'file_type' => $fileType,
                'pdf_preview_path' => $pdfPreviewPath,
                'original_name' => $customOriginalName,
                'version' => $newVersion,
                'is_selected' => true,
                'round_assigned' => $assignedRound,
            ]);
        }

        $currentStage = $manuscript->stage;
        $targetStage = ($currentStage === 'initial_assessment') ? 'initial_assessment' : 'revision';

        $manuscript->update([
            'stage' => $targetStage 
        ]);

        // RF-3: this is the end of the Revision stage — the author has
        // just submitted the revised manuscript. Ground truth only; no
        // prediction call here, since using the just-elapsed duration to
        // predict the same duration would be target leakage. Gated on
        // $currentStage (captured above, before the update) !== 'initial_assessment'
        // because this same method also handles the unrelated
        // Initial-Assessment revision-upload path, which was never a
        // Revision-stage episode and has no revision_started_at to close.
        if ($currentStage !== 'initial_assessment' && $manuscript->revision_started_at) {
            $actualRevisionDays = round(
                $manuscript->revision_started_at->diffInDays(now(), true),
                2
            );

            $manuscript->update([
                'revision_completed_at' => now(),
                'actual_revision_days' => $actualRevisionDays,
            ]);

            // Single row per manuscript+stage, same locked pattern as
            // RF-2's peer_review backfill: this works whether the row
            // currently holds the early estimate or the revision-start
            // recalculation.
            MlPrediction::where('manuscript_id', $manuscript->id)
                ->where('stage', 'revision')
                ->first()
                ?->update(['actual_days' => $actualRevisionDays]);
        }

        $redirectRoute = ($targetStage === 'initial_assessment') ? 'initial_assessment' : 'peer_review';

        if ($request->filled('author_message')) {
            \App\Models\EditorialFeedback::create([
                'manuscript_id' => $manuscript->id,
                'user_id' => Auth::id(),
                'role_type' => 'author',
                'stage' => 'revision',
                'remarks' => $request->author_message,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        
        $eics = User::role('eic')->get();

        foreach ($eics as $eic) {
            $eic->notify(new ManuscriptNotification(
                "Revision Submitted: The author has submitted revised files for manuscript ({$manuscript->reference_no}).",
                route('eic.manuscripts.stage', [$manuscript, $manuscript->stage])
            ));
        }

        return redirect()->route('author.manuscripts.stage', [
            'manuscript' => $manuscript->id, 
            'stage' => $redirectRoute
        ])->with('success', 'Revision files uploaded successfully.');
    }
}