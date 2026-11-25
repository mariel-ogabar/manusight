<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

use App\Http\Controllers\AlertController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ManuscriptAnnotationController;

use App\Http\Controllers\Admin\JournalController;
use App\Http\Controllers\Admin\PublicationDirectorDashboardController;
use App\Http\Controllers\PublicationDirector\SubjectAreaController;
use App\Http\Controllers\PublicationDirector\PublicationIssueController;
use App\Http\Controllers\Admin\StaffInvitationController;
use App\Http\Controllers\Admin\EicDashboardController;
use App\Http\Controllers\Eic\JournalController as EicJournalController;
use App\Http\Controllers\Eic\TimelineController as EicTimelineController;
use App\Http\Controllers\ExtensionRequestController;
use App\Http\Controllers\NeedsAttentionController;
use App\Http\Controllers\ScheduleChangeRequestController;
use App\Http\Controllers\Author\JournalController as AuthorJournalController;
use App\Http\Controllers\JournalStaffController;
use App\Http\Controllers\Twg\TwgController;
use App\Http\Controllers\Twg\IssueController;

use App\Http\Controllers\Twg\PublicationIssueLayoutController;

use App\Http\Controllers\Author\AuthorWorkflowController;
use App\Http\Controllers\Author\ManuscriptController;

use App\Http\Controllers\Editor\EditorController;

use App\Http\Controllers\CertificateController;

use App\Http\Controllers\ReviewerController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\PublicController;

use App\Http\Controllers\Internal\MlExportController;

use Illuminate\Support\Facades\Storage;


Route::get('/', function () {
    return redirect()->route('public.journals.index');
});

// PUBLIC ROUTES — no auth required. Read-only access to whatever has
// actually been published; every method behind these guards its own
// publication-status check (see PublicController), so nothing in draft,
// layout, or production ever becomes reachable through this group.
Route::name('public.')->group(function () {
    Route::get('/journals', [PublicController::class, 'journals'])->name('journals.index');
    Route::get('/journals/{journal}', [PublicController::class, 'journal'])->name('journals.show');
    Route::get('/journals/{journal}/issues/{issue}', [PublicController::class, 'issue'])->name('issues.show');
    Route::get('/journals/{journal}/issues/{issue}/manuscripts/{manuscript}', [PublicController::class, 'manuscript'])->name('manuscripts.show');
    Route::get('/published-files/{file}', [PublicController::class, 'download'])->name('files.download');
});

Route::middleware(['auth', 'verified', 'prevent-back-history'])->group(function () {

    // REPORTS: Publication Report and Reviewer Activity Report.
    // The controller scopes the data per role (director: all, eic: own journals,
    // author: own manuscripts, reviewer: own reviews).
    Route::middleware(['role:publication_director|eic|author|reviewer'])
        ->prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [ReportController::class, 'index'])->name('index');
            Route::get('/publications', [ReportController::class, 'publications'])->name('publications');
            Route::get('/reviewer-activity', [ReportController::class, 'reviewerActivity'])->name('reviewer-activity');
        });

    Route::get('/dashboard', function () {
        $user = Auth::user();

        if ($user instanceof User) {
            if ($user->hasRole('eic')) {
                return (new EicDashboardController)->index();
            }

            if ($user->hasRole('editor')) {
                return (new EditorController)->index(request());
            }

            if ($user->hasRole('twg_coordinator')) {
                return (new TwgController)->index(request());
            }

            if ($user->hasRole('twg_member')) {
                return (new TwgController)->taskQueue(request());
            }

            if ($user->hasRole('reviewer')) {
                return (new ReviewerController)->index(request());
            }

            return view($user->getDashboardRoute());
        }

        return redirect('/');
    })->name('dashboard');

    // NEEDS ATTENTION: counts on every dashboard link here; scoped to the signed-in user.
    Route::get('/needs-attention', [NeedsAttentionController::class, 'index'])->name('needs-attention.index');

    // AUTHOR ROUTES

    // Route to show the submission form
    Route::middleware(['role:author'])->group(function () {
        Route::get('/manuscript/create', [ManuscriptController::class, 'create'])->name('manuscript.create');
        Route::post('/manuscripts', [ManuscriptController::class, 'store'])->name('manuscripts.store');
    });

    Route::middleware(['role:author'])->prefix('author')->name('author.')->group(function () {

        Route::get('/home', [AuthorJournalController::class, 'index'])
            ->name('home');

        Route::get('/journals', [AuthorJournalController::class, 'index'])
            ->name('journals.index');

        Route::get('/journals/{journal}', [AuthorJournalController::class, 'show'])
            ->name('journals.show');

        Route::get('/journals/{journal}/manuscripts', [AuthorJournalController::class, 'manuscripts'])
            ->name('journals.manuscripts');

        Route::get('/manuscripts/{manuscript}/workflow/{stage?}', [AuthorWorkflowController::class, 'show'])
            ->name('manuscripts.stage');

        Route::get('/manuscripts/{manuscript}/workflow/{stage?}/{round?}', [AuthorWorkflowController::class, 'show'])
            ->name('manuscripts.stage');

        Route::post('/manuscripts/{manuscript}/agreement', [AuthorWorkflowController::class, 'storeAgreement'])
            ->name('manuscripts.agreement.store');

        Route::post('/manuscripts/{manuscript}/copyediting-review', [AuthorWorkflowController::class, 'submitCopyeditingReview'])
            ->name('manuscripts.copyediting-review.store');

        Route::post('/manuscripts/{manuscript}/final-proof-review', [AuthorWorkflowController::class, 'submitFinalProofReview'])
            ->name('manuscripts.final-proof-review.store');

        Route::post('/manuscripts/{manuscript}/upload-revision', [ManuscriptController::class, 'storeRevision'])
            ->name('manuscripts.upload-revision');

        Route::post('/manuscripts/{manuscript}/withdraw', [ManuscriptController::class, 'withdraw'])
            ->name('manuscripts.withdraw');
    });

    // PUBLICATION DIRECTOR ROUTES
    Route::middleware(['role:publication_director'])->prefix('publication-director')->name('publication-director.')->group(function () {

        // Dashboard
        Route::get('/dashboard', [PublicationDirectorDashboardController::class, 'index'])->name('dashboard');

        // Journal Management
        Route::get('/journals', [JournalController::class, 'index'])->name('journals.index');
        Route::get('/journals/create', [JournalController::class, 'create'])->name('journals.create');
        Route::post('/journals', [JournalController::class, 'store'])->name('journals.store');
        Route::get('/journals/{journal}', [JournalController::class, 'show'])->name('journals.show');
        Route::get('/journals/{journal}/edit', [JournalController::class, 'edit'])->name('journals.edit');
        Route::put('/journals/{journal}', [JournalController::class, 'update'])->name('journals.update');
        Route::get('/journals/{journal}/staff', [JournalController::class, 'staff'])->name('journals.staff');

        // User Management
        Route::get('/staff', [StaffInvitationController::class, 'index'])->name('staff.index');
        Route::post('/invite-staff', [StaffInvitationController::class, 'store'])->name('invite');
        Route::put('/staff/{user}', [StaffInvitationController::class, 'update'])->name('staff.update');
        Route::put('/staff/{user}/activate', [StaffInvitationController::class, 'activate'])->name('staff.activate');
        Route::put('/staff/{user}/deactivate', [StaffInvitationController::class, 'deactivate'])->name('staff.deactivate');
        Route::post('/staff/{user}/resend-invite', [StaffInvitationController::class, 'resendInvite'])->name('staff.resend-invite');
        Route::delete('/staff/{user}', [StaffInvitationController::class, 'destroy'])->name('staff.destroy');

        Route::resource('subject-areas', SubjectAreaController::class)->except(['create', 'show', 'edit']);

        // Journal Staff Roster (editors + reviewers eligible for assignment)
        // PD can manage any journal's roster — see JournalPolicy::manageStaff().
        Route::get('/journals/{journal}/staff/manage', [JournalStaffController::class, 'index'])->name('journals.staff.manage');
        Route::post('/journals/{journal}/staff', [JournalStaffController::class, 'store'])->name('journals.staff.store');
        Route::delete('/journals/{journal}/staff/{staff}', [JournalStaffController::class, 'destroy'])->name('journals.staff.destroy');

        // Publication Issues — assembling and publishing volume/issue
        // batches of ready_for_publication manuscripts. Distinct from
        // twg.issues.* (the TWG bug-ticket "Issue" model).
        Route::get('/publication-issues', [PublicationIssueController::class, 'index'])->name('publication-issues.index');
        Route::get('/publication-issues/journal/{journal}', [PublicationIssueController::class, 'showJournal'])->name('publication-issues.journal');
        Route::get('/publication-issues/{issue}', [PublicationIssueController::class, 'show'])->name('publication-issues.show');
        Route::post('/publication-issues', [PublicationIssueController::class, 'store'])->name('publication-issues.store');
        Route::post('/publication-issues/{issue}/manuscripts', [PublicationIssueController::class, 'attachManuscript'])->name('publication-issues.attach');
        Route::delete('/publication-issues/{issue}/manuscripts/{manuscript}', [PublicationIssueController::class, 'detachManuscript'])->name('publication-issues.detach');
        Route::post('/publication-issues/{issue}/reorder', [PublicationIssueController::class, 'reorder'])->name('publication-issues.reorder');
        Route::post('/publication-issues/{issue}/send-to-layout', [PublicationIssueController::class, 'sendToLayout'])->name('publication-issues.send-to-layout');
        Route::post('/publication-issues/{issue}/reopen-layout', [PublicationIssueController::class, 'reopenLayout'])->name('publication-issues.reopen-layout');
        Route::post('/publication-issues/{issue}/publish', [PublicationIssueController::class, 'publish'])->name('publication-issues.publish');

        // Journal-scoped published-manuscripts list, and the consolidated
        // per-manuscript publication-details edit form. Separate from the
        // publication-issues.* routes above since these operate on a
        // single manuscript's metadata rather than issue assembly.
        Route::get('/journals/{journal}/published-manuscripts', [PublicationIssueController::class, 'publishedManuscripts'])->name('publication-issues.published');
        Route::get('/manuscripts/{manuscript}/publication-details', [PublicationIssueController::class, 'editMetadata'])->name('manuscripts.publication-details.edit');
        Route::put('/manuscripts/{manuscript}/publication-details', [PublicationIssueController::class, 'updateMetadata'])->name('manuscripts.publication-details.update');
        Route::get('/publication-issues/{issue}/manage', [PublicationIssueController::class, 'manage'])->name('publication-issues.manage');
    });


    // EIC ROUTES

    Route::middleware(['role:eic'])->prefix('eic')->name('eic.')->group(function () {

        // EIC Dashboard
        Route::get('/dashboard', [EicDashboardController::class, 'index'])->name('dashboard');

        // EIC REPORTS
        Route::get('/reports', function () {
            return view('eic.reports');
        })->name('reports');

        // EIC JOURNAL SETTINGS
        Route::get('/journals', [EicJournalController::class, 'index'])
            ->name('journals.index');

        Route::get('/journals/{journal}', [EicJournalController::class, 'show'])
            ->name('journals.show');

        Route::get('/journals/{journal}/manuscripts', [EicJournalController::class, 'manuscripts'])
            ->name('journals.manuscripts');

        Route::get('/journals/{journal}/edit', [EicJournalController::class, 'edit'])
            ->name('journals.edit');

        Route::put('/journals/{journal}', [EicJournalController::class, 'update'])
            ->name('journals.update');

        Route::get('/journals/{journal}/staff', [EicJournalController::class, 'staff'])
            ->name('journals.staff');

        // Journal Staff Roster (editors + reviewers eligible for assignment) —
        // scoped to the EIC's own journal via JournalPolicy::manageStaff().
        // Distinct from journals.staff above, which is the read-only
        // "who's currently assigned" view.
        Route::get('/journals/{journal}/staff/manage', [JournalStaffController::class, 'index'])->name('journals.staff.manage');
        Route::post('/journals/{journal}/staff', [JournalStaffController::class, 'store'])->name('journals.staff.store');
        Route::delete('/journals/{journal}/staff/{staff}', [JournalStaffController::class, 'destroy'])->name('journals.staff.destroy');

        // EDITORIAL WORKFLOW
        Route::get('/manuscripts/{manuscript}/workflow/{stage?}/{round?}', [EicDashboardController::class, 'show'])->name('manuscripts.stage');
        Route::post('/manuscripts/{manuscript}/assess', [EicDashboardController::class, 'assessInitial'])->name('manuscripts.assess');
        Route::post('/manuscripts/{manuscript}/assign-editor', [EicDashboardController::class, 'assignEditor'])->name('manuscripts.assign-editor');
        Route::post('/manuscripts/{manuscript}/final-decision', [EicDashboardController::class, 'submitFinalDecision'])->name('manuscripts.final-decision');
        Route::post('/manuscripts/{manuscript}/endorse', [EicDashboardController::class, 'submitEndorsement'])->name('manuscripts.endorse');

        // TIMELINE: the EIC controls the scheduled timeline. Role middleware is not
        // enough on its own; TimelineController also requires journal->eic_id === auth id.
        Route::prefix('/manuscripts/{manuscript}/timeline')->name('manuscripts.timeline.')->group(function () {
            Route::post('/initialize', [EicTimelineController::class, 'initializeSchedule'])->name('initialize');
            Route::get('/{stage}/preview', [EicTimelineController::class, 'preview'])->name('preview');
            Route::post('/{stage}/adjust', [EicTimelineController::class, 'adjust'])->name('adjust');
            Route::post('/{stage}/dates', [EicTimelineController::class, 'setDates'])->name('dates');
            Route::post('/{stage}/lock', [EicTimelineController::class, 'lock'])->name('lock');
            Route::post('/{stage}/unlock', [EicTimelineController::class, 'unlock'])->name('unlock');
            Route::post('/{stage}/apply-ml', [EicTimelineController::class, 'applyMl'])->name('apply-ml');
            Route::post('/{stage}/keep', [EicTimelineController::class, 'keep'])->name('keep');

            Route::post('/requests/{changeRequest}/approve', [EicTimelineController::class, 'approveRequest'])->name('requests.approve');
            Route::post('/requests/{changeRequest}/decline', [EicTimelineController::class, 'declineRequest'])->name('requests.decline');
        });
    });


    // SCHEDULE CHANGE REQUESTS: request only. The controller also checks which stages the user works on.
    Route::middleware(['role:editor|twg_coordinator|publication_director'])->group(function () {
        Route::post('/manuscripts/{manuscript}/schedule-requests', [ScheduleChangeRequestController::class, 'store'])->name('schedule-requests.store');
    });


    // EXTENSION REQUESTS: authors (Revision) and reviewers (Peer Review). The controller checks the stage.
    Route::middleware(['role:author|reviewer'])->group(function () {
        Route::post('/manuscripts/{manuscript}/extension-requests', [ExtensionRequestController::class, 'store'])->name('extension-requests.store');
    });


    // REVIEWER ROUTES
    Route::middleware(['role:reviewer'])->prefix('reviewer')->name('reviewer.')->group(function () {
        Route::get('/dashboard', [ReviewerController::class, 'index'])->name('dashboard');
        Route::get('/manuscripts/{manuscript}/{stage?}', [ReviewerController::class, 'show'])->name('manuscripts.show');
        Route::post('/manuscripts/{manuscript}/response', [ReviewerController::class, 'storeResponse'])->name('response');
        Route::post('/manuscripts/{manuscript}/review', [ReviewerController::class, 'storeReview'])->name('review');
        Route::post('/manuscripts/{manuscript}/attachments', [ReviewerController::class, 'storeAttachment'])->name('attachment.store');
        Route::get('/attachments/{attachment}/preview', [ReviewerController::class, 'previewAttachment'])->name('attachment.preview');
        Route::delete('/attachments/{attachment}', [ReviewerController::class, 'destroyAttachment'])->name('attachment.destroy');
    });


    // EDITOR ROUTES
    Route::middleware(['role:editor'])->prefix('editor')->name('editor.')->group(function () {
        Route::get('/dashboard', [EditorController::class, 'index'])->name('dashboard');
        Route::get('/manuscripts', [EditorController::class, 'index'])->name('manuscripts.index');
        Route::get('/journals/{journal}/manuscripts', [EditorController::class, 'journalManuscripts'])->name('journals.manuscripts');
        Route::get('/manuscripts/{manuscript}/workflow/{stage?}', [EditorController::class, 'show'])->name('manuscripts.stage');
        Route::get('/manuscripts/{manuscript}/workflow/{stage?}/{round?}', [EditorController::class, 'show'])->name('manuscripts.stage');
        Route::post('/manuscripts/{manuscript}/assign-reviewers', [EditorController::class, 'assignReviewers'])->name('manuscripts.assign-reviewers');
        Route::post('/manuscripts/{manuscript}/reviewers/{reviewer}/cancel', [EditorController::class, 'cancelReviewer'])->name('manuscripts.cancel-reviewer');
        Route::post('/manuscripts/{manuscript}/reviewers/{reviewer}/deadline', [EditorController::class, 'updateReviewerDeadline'])->name('manuscripts.update-reviewer-deadline');
        Route::post('/manuscripts/{manuscript}/reviewers/{reviewer}/remind', [EditorController::class, 'remindReviewer'])->name('manuscripts.remind-reviewer');
        Route::get('/manuscripts/{manuscript}/evaluation', [EditorController::class, 'showEvaluation'])->name('manuscripts.evaluation');
        Route::post('/manuscripts/{manuscript}/recommendation', [EditorController::class, 'storeRecommendation'])->name('manuscripts.recommendation');
        Route::post('/manuscripts/{manuscript}/post-revision', [EditorController::class, 'storePostRevisionAction'])->name('manuscripts.post-revision');
        Route::post('/manuscripts/{manuscript}/workflow/new-review-round', [EditorController::class, 'startNextReviewRound'])->name('manuscripts.new-review-round');

        // Added: Text comparison route for manuscript revisions
        Route::get('/manuscripts/{manuscript}/compare-revision', [EditorController::class, 'compareRevision'])->name('manuscripts.compare');
    });


    // TWG ROUTES
    Route::middleware(['role:twg_coordinator|twg_member'])->prefix('twg')->name('twg.')->group(function () {
        Route::get('/dashboard', [TwgController::class, 'index'])->name('dashboard');
        Route::get('/manuscripts', [TwgController::class, 'index'])->name('manuscripts.index');
        Route::get('/journals/{journal}/manuscripts', [TwgController::class, 'journalManuscripts'])->name('journals.manuscripts');
        Route::get('/manuscripts/{manuscript}/workflow/{stage?}', [TwgController::class, 'show'])
            ->name('manuscripts.stage');
        Route::get('/taskqueue', [TwgController::class, 'taskQueue'])->name('taskqueue');
        Route::get('/taskqueue/journals/{journal}', [TwgController::class, 'taskQueueJournal'])->name('taskqueue.journal');

        Route::post('/manuscripts/{manuscript}/assign-roles', [TwgController::class, 'assignRoles'])
            ->name('manuscripts.assign-roles');
        Route::post('/manuscripts/{manuscript}/copyediting-review', [TwgController::class, 'submitCopyeditingReview'])
            ->name('manuscripts.copyediting-review');
        Route::post('/manuscripts/{manuscript}/typesetting-review', [TwgController::class, 'submitTypesettingReview'])
            ->name('manuscripts.typesetting-review');
        Route::post('/manuscripts/{manuscript}/final-proof', [TwgController::class, 'generateFinalProof'])
            ->name('manuscripts.final-proof');
        Route::post('/manuscripts/{manuscript}/revert-to-copyediting', [TwgController::class, 'revertToCopyediting'])
            ->name('manuscripts.revert-to-copyediting');
        Route::post('/manuscripts/{manuscript}/revert-to-typesetting', [TwgController::class, 'revertToTypesetting'])
            ->name('manuscripts.revert-to-typesetting');

        // Publication issue layout — building the combined issue file
        // (cover, TOC, merged pagination) once a PD has sent a draft
        // issue to layout. Both Coordinator and member (Typesetter) hit
        // this group; each action checks its own required role inside
        // PublicationIssueLayoutController, same pattern already used by
        // TwgController::submitTypesettingReview() actor checks above.
        Route::get('/publication-issues', [PublicationIssueLayoutController::class, 'index'])->name('publication-issues.index');
        Route::post('/publication-issues/{issue}/assign-typesetter', [PublicationIssueLayoutController::class, 'assignTypesetter'])->name('publication-issues.assign-typesetter');
        Route::post('/publication-issues/{issue}/upload-layout', [PublicationIssueLayoutController::class, 'uploadLayout'])->name('publication-issues.upload-layout');
        Route::post('/publication-issues/{issue}/approve-layout', [PublicationIssueLayoutController::class, 'approveLayout'])->name('publication-issues.approve-layout');
    });

    Route::middleware(['role:twg_coordinator'])->prefix('twg')->name('twg.')->group(function () {
        Route::get('/issues', [IssueController::class, 'index'])->name('issues.index');
        Route::post('/manuscripts/{manuscript}/issues', [IssueController::class, 'store'])->name('issues.store');
        Route::patch('/issues/{issue}/status', [IssueController::class, 'updateStatus'])->name('issues.update-status');
    });

    // NOTIFICATION ROUTES (Centralized)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/markAllAsRead', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::get('/notifications/{id}/redirect', [NotificationController::class, 'readAndRedirect'])->name('notifications.redirect');

    // Timeline alert lifecycle (per recipient; only the owner of the row may act)
    Route::post('/alerts/{recipient}/read', [AlertController::class, 'read'])->name('alerts.read');
    Route::post('/alerts/{recipient}/acknowledge', [AlertController::class, 'acknowledge'])->name('alerts.acknowledge');
    Route::post('/alerts/{recipient}/resolve', [AlertController::class, 'resolve'])->name('alerts.resolve');


    // 1. Manuscript Files Stream (Author uploads)
    Route::get('/manuscripts/files/{file}/stream', function ($fileId) {
        $manuscriptFile = \App\Models\ManuscriptFile::find($fileId)
            ?? \App\Models\ManuscriptFile::where('file_path', 'like', "%{$fileId}%")->first()
            ?? \App\Models\ManuscriptFile::where('pdf_preview_path', 'like', "%{$fileId}%")->first();

        if (!$manuscriptFile) {
            abort(404, 'Manuscript file not found.');
        }

        // Suriin ang file_path o i-fallback sa pdf_preview_path kung alin ang valid sa disk
        $path = $manuscriptFile->file_path ? str_replace('\\', '/', $manuscriptFile->file_path) : null;

        if (!$path || !Storage::disk('public')->exists($path)) {
            $fallbackPath = $manuscriptFile->pdf_preview_path ? str_replace('\\', '/', $manuscriptFile->pdf_preview_path) : null;
            if ($fallbackPath && Storage::disk('public')->exists($fallbackPath)) {
                $path = $fallbackPath;
            }
        }

        if (!$path || !Storage::disk('public')->exists($path)) {
            abort(404, 'File does not exist on disk.');
        }

        return response()->file(Storage::disk('public')->path($path), [
            'Content-Disposition' => 'inline; filename="' . ($manuscriptFile->original_name ?: basename($path)) . '"'
        ]);
    })->name('files.stream');

    // 2. Reviewer Attachments Stream (Reviewer uploads)
    Route::get('/reviewer/attachments/{attachment}/stream', function ($attachmentId) {
        $attachment = \App\Models\ReviewAttachment::findOrFail($attachmentId);
        $path = $attachment->file_path ?? $attachment->pdf_preview_path;
        $path = $path ? str_replace('\\', '/', $path) : null;

        if (!$path || !Storage::disk('public')->exists($path)) {
            $fallbackPath = $attachment->pdf_preview_path ? str_replace('\\', '/', $attachment->pdf_preview_path) : null;
            if ($fallbackPath && Storage::disk('public')->exists($fallbackPath)) {
                $path = $fallbackPath;
            }
        }

        if (!$path || !Storage::disk('public')->exists($path)) {
            abort(404, 'Reviewer attachment not found on disk.');
        }

        return response()->file(Storage::disk('public')->path($path), [
            'Content-Disposition' => 'inline; filename="' . ($attachment->original_name ?: basename($path)) . '"'
        ]);
    })->name('reviewer.attachment.stream');

    // 3. Editorial Feedback Stream (EIC / Editor uploads)
    Route::get('/editorial-feedbacks/{feedback}/stream', function ($feedbackId) {
        $feedback = \App\Models\EditorialFeedback::where('id', $feedbackId)->first()
            ?? \App\Models\EditorialFeedback::where('manuscript_id', $feedbackId)->latest()->first();

        if (!$feedback) {
            abort(404, 'Feedback record not found.');
        }

        $index = request()->query('index', 0);

        $decodedFiles = json_decode($feedback->file_path, true);
        $filePaths = is_array($decodedFiles) ? $decodedFiles : [$feedback->file_path];

        $decodedPreviews = json_decode($feedback->pdf_preview_path ?? '', true);
        $previewPaths = is_array($decodedPreviews) ? $decodedPreviews : [$feedback->pdf_preview_path];

        $selectedPath = $filePaths[$index] ?? $previewPaths[$index] ?? $filePaths[0] ?? null;

        if (is_numeric($selectedPath)) {
            $manuscriptFile = \App\Models\ManuscriptFile::find($selectedPath);
            if ($manuscriptFile) {
                $selectedPath = $manuscriptFile->file_path ?? $manuscriptFile->pdf_preview_path;
            }
        }

        if (!$selectedPath) {
            abort(404, 'Feedback file path is empty.');
        }

        $selectedPath = str_replace('\\', '/', $selectedPath);

        if (!Storage::disk('public')->exists($selectedPath)) {
            abort(404, 'Feedback file path not found on disk.');
        }

        $filename = basename($selectedPath);

        return response()->file(Storage::disk('public')->path($selectedPath), [
            'Content-Disposition' => 'inline; filename="' . $filename . '"'
        ]);
    })->name('feedback.stream');

    // ANNOTATION & PREVIEW ROUTES (Nasa ibaba na dapat ito)
    Route::get('/manuscripts/{manuscript}/files/{file}/preview', [ManuscriptAnnotationController::class, 'preview'])->name('manuscripts.preview');
    Route::get('/manuscripts/{manuscript}/annotate/{file}',[ManuscriptAnnotationController::class, 'show'])->name('manuscripts.annotate');

    // CERTIFICATE ROUTE
    Route::get('/manuscripts/{manuscript}/certificates', [CertificateController::class, 'index'])
        ->name('manuscripts.certificates.index');

    Route::get('/manuscripts/{manuscript}/certificates/publication', [CertificateController::class, 'generateCertificate'])
        ->name('manuscripts.certificate');
    
    Route::get('/manuscripts/{manuscript}/certificates/achievement', [CertificateController::class, 'generateAchievement'])
        ->name('manuscripts.certificate.achievement');
    
    Route::get('/manuscripts/{manuscript}/certificates/review', [CertificateController::class, 'generateReview'])
        ->name('manuscripts.certificate.review');

    // INLINE TEXT EDITOR ROUTES (Author, Editor, Copyeditor)
    Route::get('/manuscripts/{manuscript}/files/{file}/editor', [ManuscriptAnnotationController::class, 'editor'])->name('manuscripts.editor');
    Route::post('/manuscripts/{manuscript}/files/{file}/editor', [ManuscriptAnnotationController::class, 'saveEditor'])->name('manuscripts.editor.save');
    Route::get('/{manuscript}/annotations', [ManuscriptAnnotationController::class, 'index'])->name('annotations.index');
    Route::post('/manuscripts/{manuscript}/files/{file}/annotations', [ManuscriptAnnotationController::class, 'store'])->name('annotations.store');
    Route::delete('/annotations/{annotation}', [ManuscriptAnnotationController::class, 'destroy']);

    // MULA SA STASH: Update route para sa files
    Route::post('/files/{file}/update', [ManuscriptAnnotationController::class, 'update'])
        ->name('files.update');

});

Route::get('/preview-email', function () {
    // Grab the first actual user from your database to satisfy the type hint
    $dummyUser = \App\Models\User::first(); 
    
    // Fallback: If your database is completely empty, uncomment the line below instead:
    // $dummyUser = new \App\Models\User(['first_name' => 'Andres', 'last_name' => 'Cruz', 'email' => 'dummy@example.com']);

    // Fake token
    $dummyToken = 'sample-invitation-token-12345';

    return new \App\Mail\StaffInvitationMail($dummyUser, $dummyToken);
});

// Routes for the invited staff member to set their password
Route::get('/invite/accept', [StaffInvitationController::class, 'showSetupForm'])->name('invite.accept');
Route::post('/invite/accept', [StaffInvitationController::class, 'completeRegistration'])->name('invite.complete');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware('ml.export')
    ->get('/internal/ml-export/{model}', [MlExportController::class, 'export']);

require __DIR__.'/auth.php';