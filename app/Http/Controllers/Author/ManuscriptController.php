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
            'supplementary_file' => 'nullable|file|mimes:pdf,docx,doc,zip|mimetypes:application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/msword,application/zip|max:51200',
        ], [
            'title.required' => 'The title field is required.',
            'abstract.required' => 'The abstract field is required.',
            'ai_declaration.required' => 'The AI Declaration Statement is required.',
            'page_count.required' => 'The page count field is required.',
            'keywords.required' => 'Please provide at least one keyword.',
            'manuscript_file.required' => 'Please upload the main manuscript file.',
            'manuscript_file.mimes' => 'The manuscript file must be a PDF or Word document.',
            'manuscript_file.max' => 'The manuscript file may not be greater than 25MB.',
            'cover_letter.mimes' => 'The cover letter must be a PDF or Word document.',
            'cover_letter.max' => 'The cover letter may not be greater than 5MB.',
            'supplementary_file.mimes' => 'The supplementary file must be a PDF, Word document, or ZIP file.',
            'supplementary_file.max' => 'The supplementary file may not be greater than 50MB.',
        ]);
        
        /** @var Manuscript $manuscript */
        DB::transaction(function () use ($request, &$manuscript) {
            $journal = Journal::findOrFail($request->journal_id);

            // Uses the EIC configuration: prefix + year + padded start number + count
            $latestManuscript = Manuscript::where('journal_id', $journal->id)->latest('id')->first();
            
            if ($latestManuscript && preg_match('/-(\d+)$/', $latestManuscript->reference_no, $matches)) {
                $nextNumber = intval($matches) + 1;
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

            // RF-1 log entry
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

            // RF-2 early estimate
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

            // RF-3 speculative early estimate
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

            // Timeline: lay out the scheduled timeline from the ML estimates above.
            rescue(function () use ($manuscript) {
                $scheduler = app(\App\Services\TimelineScheduler::class);
                $scheduler->initialize($manuscript);
                $scheduler->markStarted($manuscript, 'initial_assessment', $manuscript->created_at);
            });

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

            // ✅ SCOPED NOTIFICATION: Tanging ang EIC lang ng mismong Journal na ito ang makakatanggap!
            if ($manuscript) {
                $journalEic = $journal->eic ?? ($journal->eic_id ? User::find($journal->eic_id) : null);

                if ($journalEic) {
                    $journalEic->notify(new ManuscriptNotification(
                        "New Submission: A new manuscript ({$manuscript->reference_no}) - \"{$manuscript->title}\" has been submitted to {$journal->title} and requires your initial assessment.",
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

        abort_if($manuscript->isWithdrawn(), 403, 'This manuscript has been withdrawn.');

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
                function ($attribute, $value, $fail) use ($request) {
                    preg_match('/files\.(\d+)\.file/', $attribute, $matches);
                    $index = $matches[1] ?? null;
                    
                    if ($index !== null) {
                        $fileType = $request->input("files.{$index}.file_type");
                        $extension = strtolower($value->getClientOriginalExtension());
                        $fileSize = $value->getSize(); // Size in bytes

                        if ($fileType === 'manuscript') {
                            if (!in_array($extension, ['pdf', 'docx', 'doc'])) {
                                $fail('The manuscript file must be a PDF, DOC, or DOCX document.');
                            }
                            if ($fileSize > 25 * 1024 * 1024) {
                                $fail('The manuscript file must not be greater than 25MB.');
                            }
                        }
                        elseif ($fileType === 'cover_letter') {
                            if (!in_array($extension, ['pdf', 'docx', 'doc'])) {
                                $fail('The cover letter must be a PDF, DOC, or DOCX document.');
                            }
                            if ($fileSize > 5 * 1024 * 1024) {
                                $fail('The cover letter must not be greater than 5MB.');
                            }
                        }
                        elseif ($fileType === 'supplementary') {
                            if (!in_array($extension, ['pdf', 'docx', 'doc', 'zip'])) {
                                $fail('The supplementary file must be a PDF, DOC, DOCX, or ZIP file.');
                            }
                            if ($fileSize > 50 * 1024 * 1024) {
                                $fail('The supplementary file must not be greater than 50MB.');
                            }
                        }
                    }
                },
            ],
        ], [
            'files.required' => 'Please upload at least one revision file.',
            'files.*.file_type.in' => 'Invalid file type selected.',
        ]);


        $submittedVersion = 1;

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
            $submittedVersion = max($submittedVersion, $newVersion);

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

        if ($currentStage !== 'initial_assessment' && $manuscript->revision_started_at) {
            $actualRevisionDays = round(
                $manuscript->revision_started_at->diffInDays(now(), true),
                2
            );

            $manuscript->update([
                'revision_completed_at' => now(),
                'actual_revision_days' => $actualRevisionDays,
            ]);

            MlPrediction::where('manuscript_id', $manuscript->id)
                ->where('stage', 'revision')
                ->first()
                ?->update(['actual_days' => $actualRevisionDays]);

            rescue(fn () => app(\App\Services\TimelineScheduler::class)
                ->markCompleted($manuscript, 'revision', now(), (float) $actualRevisionDays));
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
        
        // ✅ SCOPED NOTIFICATION: Ang EIC ng mismong Journal at ang assigned Editor lamang ng papel ang makakatanggap
        $journalEic = $manuscript->journal?->eic 
            ?? ($manuscript->journal?->eic_id ? User::find($manuscript->journal->eic_id) : null);

        if ($journalEic) {
            $journalEic->notify(new ManuscriptNotification(
                "Revision Submitted: The author has submitted revised files for manuscript ({$manuscript->reference_no}).",
                route('eic.manuscripts.stage', [$manuscript, $manuscript->stage])
            ));
        }

        if ($manuscript->assigned_editor_id) {
            $assignedEditor = $manuscript->assignedEditor ?? User::find($manuscript->assigned_editor_id);
            if ($assignedEditor) {
                $assignedEditor->notify(new ManuscriptNotification(
                    "Revision Submitted: Revised files uploaded for your assigned manuscript ({$manuscript->reference_no}).",
                    route('editor.manuscripts.stage', [$manuscript, $manuscript->stage])
                ));
            }
        }

        // Author confirmation (UC03 step 7.5): reference number, version number
        // and submission time. A delivery failure is logged and must not roll
        // back the submission (UC03 exception 7.5).
        try {
            Auth::user()->notify(new ManuscriptNotification(
                "Revision Received: Your revised files for manuscript {$manuscript->reference_no} "
                . "(version {$submittedVersion}) were submitted on "
                . now()->format('F j, Y, g:i A') . '.',
                route('author.manuscripts.stage', [
                    'manuscript' => $manuscript->id,
                    'stage' => $redirectRoute,
                ])
            ));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('author.manuscripts.stage', [
            'manuscript' => $manuscript->id, 
            'stage' => $redirectRoute
        ])->with('success', 'Revision files uploaded successfully.');
    }

    /**
     * UC28 Withdraw Manuscript. Author-only, until the manuscript reaches
     * Production. Keeps the record, files and audit log.
     */
    public function withdraw(Request $request, Manuscript $manuscript)
    {
        if ($manuscript->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        // Exception 3.1: already withdrawn or past the withdrawable stages.
        if (! $manuscript->canBeWithdrawn()) {
            return back()->withErrors([
                'withdrawal' => 'This manuscript can no longer be withdrawn. Please contact the Editor-in-Chief.',
            ]);
        }

        // Exception 4.1: a reason is required, and the author must confirm.
        $validated = $request->validate([
            'withdrawal_reason'  => ['required', 'string', 'min:10', 'max:1000'],
            'confirm_withdrawal' => ['accepted'],
        ], [
            'withdrawal_reason.required'  => 'Please provide a reason for withdrawing this manuscript.',
            'withdrawal_reason.min'       => 'Please give a little more detail (at least 10 characters).',
            'confirm_withdrawal.accepted' => 'Please confirm that you want to withdraw this manuscript.',
        ]);

        $reason        = trim($validated['withdrawal_reason']);
        $previousStage = is_object($manuscript->stage) ? $manuscript->stage->value : $manuscript->stage;
        $viewStage     = in_array($previousStage, ['revision', 'editor_assignment'], true) ? 'peer_review' : $previousStage;
        $cancelledIds  = [];

        // Exception 5.2: if any required step fails, nothing is withdrawn.
        \Illuminate\Support\Facades\DB::transaction(function () use ($manuscript, $reason, $previousStage, &$cancelledIds) {
            // 5.2 Status, date, reason, user; 5.5 tag out of ML training.
            $manuscript->update([
                'status'            => 'Withdrawn',
                'withdrawn_at'      => now(),
                'withdrawn_by'      => Auth::id(),
                'withdrawal_reason' => $reason,
                'exclude_from_ml'   => true,
            ]);

            // 5.3 Cancel pending invitations and active review assignments.
            // Completed and declined reviews are kept as they are.
            $pending = $manuscript->reviewers()
                ->wherePivotIn('status', ['invited', 'in_progress'])
                ->get();

            foreach ($pending as $reviewer) {
                $manuscript->reviewers()->updateExistingPivot($reviewer->id, ['status' => 'cancelled']);
                $cancelledIds[] = $reviewer->id;
            }

            // 5.4 Stop alerts. The monitors skip withdrawn manuscripts, so
            // close the ones already open so nobody keeps seeing them.
            $manuscript->scheduleAlerts()->unresolved()->get()
                ->each(fn ($alert) => $alert->markResolved('auto'));

            // 5.6 Audit log (previous stage is kept as the log's stage).
            app(\App\Services\AuditLogger::class)->record(
                $manuscript,
                $previousStage,
                \App\Enums\AuditEvent::WITHDRAWN,
                ['status' => 'Active'],
                ['status' => 'Withdrawn'],
                Auth::id(),
                $reason,
            );
        });

        // 5.7 / 5.8 Notifications. Failures are logged and never undo the
        // withdrawal (exceptions 5.7 and 5.8).
        $ref  = $manuscript->reference_no;
        $when = now()->format('F j, Y, g:i A');
        $send = function ($user, string $message, string $url) {
            if (! $user) {
                return;
            }
            try {
                $user->notify(new ManuscriptNotification($message, $url));
            } catch (\Throwable $e) {
                report($e);
            }
        };

        $eic = $manuscript->journal?->eic
            ?? ($manuscript->journal?->eic_id ? User::find($manuscript->journal->eic_id) : null);
        $send($eic, "Manuscript Withdrawn: The author withdrew {$ref}. Reason: {$reason}", route('eic.manuscripts.stage', [$manuscript, $previousStage]));

        if ($manuscript->assigned_editor_id) {
            $send(
                $manuscript->assignedEditor ?? User::find($manuscript->assigned_editor_id),
                "Manuscript Withdrawn: The author withdrew {$ref}. Reason: {$reason}",
                route('editor.manuscripts.stage', [$manuscript, $previousStage])
            );
        }

        foreach (User::whereIn('id', $cancelledIds)->get() as $reviewer) {
            $send($reviewer, "Review Cancelled: The author withdrew manuscript {$ref}. No further action is needed from you.", route('dashboard'));
        }

        // TWG staff only if the manuscript had already been handed to them.
        $twgIds = array_filter([
            $manuscript->assigned_copyeditor_id,
            $manuscript->assigned_typesetter_id,
            $manuscript->assigned_proofreader_id,
        ]);
        foreach (User::whereIn('id', array_unique($twgIds))->get() as $twg) {
            $send($twg, "Manuscript Withdrawn: The author withdrew {$ref}. Please stop work on it.", route('dashboard'));
        }

        $send(
            Auth::user(),
            "Withdrawal Confirmed: Manuscript {$ref} was withdrawn on {$when}. Your files and history are kept on record.",
            route('author.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $viewStage])
        );

        return redirect()->route('author.manuscripts.stage', [
            'manuscript' => $manuscript->id,
            'stage'      => $viewStage,
        ])->with('success', 'Manuscript withdrawn. Your files and history are kept on record.');
    }
}
