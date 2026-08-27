<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ManuscriptAnnotationController;

use App\Http\Controllers\Admin\JournalController;
use App\Http\Controllers\Admin\PublicationDirectorDashboardController;
use App\Http\Controllers\Admin\StaffInvitationController;
use App\Http\Controllers\Admin\EicDashboardController;
use App\Http\Controllers\Eic\JournalController as EicJournalController;
use App\Http\Controllers\JournalStaffController;
use App\Http\Controllers\Twg\TwgController;
use App\Http\Controllers\Twg\IssueController; 
use App\Http\Controllers\PublicationIssueController;

use App\Http\Controllers\Author\AuthorWorkflowController;
use App\Http\Controllers\Author\ManuscriptController;

use App\Http\Controllers\Editor\EditorController;

use App\Http\Controllers\ReviewerController;
use Illuminate\Support\Facades\Storage;


Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function () {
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

   // AUTHOR ROUTES

    // Route to show the submission form
    Route::get('/manuscript/create', function () {
        return view('author.submission_form');
    })->name('manuscript.create');

    Route::post('/manuscripts', [ManuscriptController::class, 'store'])->name('manuscripts.store');

   // Multi-stage workflow tracking and dynamic stage routing for author
    Route::middleware(['role:author'])->prefix('author')->name('author.')->group(function () {
        Route::get('/manuscripts/{manuscript}/workflow/{stage?}', [AuthorWorkflowController::class, 'show'])->name('manuscripts.stage');
        Route::get('/manuscripts/{manuscript}/workflow/{stage?}/{round?}', [AuthorWorkflowController::class, 'show'])->name('manuscripts.stage');
        Route::post('/manuscripts/{manuscript}/agreement', [AuthorWorkflowController::class, 'storeAgreement'])->name('manuscripts.agreement.store');
        Route::post('/manuscripts/{manuscript}/copyediting-review', [AuthorWorkflowController::class, 'submitCopyeditingReview'])->name('manuscripts.copyediting-review.store');
        Route::post('/manuscripts/{manuscript}/final-proof-review', [AuthorWorkflowController::class, 'submitFinalProofReview'])->name('manuscripts.final-proof-review.store');
        Route::post('/manuscripts/{manuscript}/upload-revision', [ManuscriptController::class, 'storeRevision'])->name('manuscripts.upload-revision');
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
        Route::delete('/staff/{user}', [StaffInvitationController::class, 'destroy'])->name('staff.destroy');

        // Journal Staff Roster (editors + reviewers eligible for assignment)
        // PD can manage any journal's roster — see JournalPolicy::manageStaff().
        Route::get('/journals/{journal}/staff/manage', [JournalStaffController::class, 'index'])->name('journals.staff.manage');
        Route::post('/journals/{journal}/staff', [JournalStaffController::class, 'store'])->name('journals.staff.store');
        Route::delete('/journals/{journal}/staff/{staff}', [JournalStaffController::class, 'destroy'])->name('journals.staff.destroy');

        // Publication Issues — PD's cross-journal queue (the only role that
        // sees issues across every journal at once; per-journal views live
        // under eic./twg. below). Detail page and stage actions are shared
        // routes further down, gated by PublicationIssuePolicy.
        Route::get('/issues', [PublicationIssueController::class, 'index'])->name('issues.index');
});


    // EIC ROUTES 
    Route::middleware(['role:eic'])->prefix('eic')->name('eic.')->group(function ()  {

        // EIC Dashboard
        Route::get('/dashboard', [EicDashboardController::class, 'index'])->name('dashboard');
        // EIC REPORTS
        Route::get('/reports', function () {return view('eic.reports');})->name('reports');

        // EIC JOURNAL SETTINGS
        Route::get('/journals', [EicJournalController::class, 'index'])
            ->name('journals.index');

        Route::get('/journals/{journal}', [EicJournalController::class, 'show'])
            ->name('journals.show');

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

        // Publication Issues — EIC's per-journal issue list (Draft Prep
        // curation lives here; only the EIC can create a new issue).
        Route::get('/journals/{journal}/issues', [PublicationIssueController::class, 'index'])->name('journals.issues.index');
        Route::get('/journals/{journal}/issues/create', [PublicationIssueController::class, 'create'])->name('journals.issues.create');
        Route::post('/journals/{journal}/issues', [PublicationIssueController::class, 'store'])->name('journals.issues.store');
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
        Route::get('/manuscripts/{manuscript}/workflow/{stage?}', [EditorController::class, 'show'])->name('manuscripts.stage');
        Route::get('/manuscripts/{manuscript}/workflow/{stage?}/{round?}', [EditorController::class, 'show'])->name('manuscripts.stage');
        Route::post('/manuscripts/{manuscript}/assign-reviewers', [EditorController::class, 'assignReviewers'])->name('manuscripts.assign-reviewers');
        Route::get('/manuscripts/{manuscript}/evaluation', [EditorController::class, 'showEvaluation'])->name('manuscripts.evaluation');
        Route::post('/manuscripts/{manuscript}/recommendation', [EditorController::class, 'storeRecommendation'])->name('manuscripts.recommendation');
        Route::post('/manuscripts/{manuscript}/post-revision', [EditorController::class, 'storePostRevisionAction'])->name('manuscripts.post-revision');
        Route::post('/manuscripts/{manuscript}/workflow/new-review-round', [EditorController::class, 'startNextReviewRound'])->name('manuscripts.new-review-round');
    });

   // TWG ROUTES
    Route::middleware(['role:twg_coordinator|twg_member'])->prefix('twg')->name('twg.')->group(function () {
        Route::get('/dashboard', [TwgController::class, 'index'])->name('dashboard');
        Route::get('/manuscripts', [TwgController::class, 'index'])->name('manuscripts.index');
        Route::get('/manuscripts/{manuscript}/workflow/{stage?}', [TwgController::class, 'show'])
            ->name('manuscripts.stage');
        Route::get('/taskqueue', [TwgController::class, 'taskQueue'])->name('taskqueue');    
    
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
    });

    Route::middleware(['role:twg_coordinator'])->prefix('twg')->name('twg.')->group(function () {
        Route::get('/issues', [IssueController::class, 'index'])->name('issues.index');
        Route::post('/manuscripts/{manuscript}/issues', [IssueController::class, 'store'])->name('issues.store');
        Route::patch('/issues/{issue}/status', [IssueController::class, 'updateStatus'])->name('issues.update-status');

        // Publication Issues — TWG Coordinator's per-journal issue list
        // (Layout Compilation uploads happen from the shared detail page,
        // routed below). Deliberately distinct name from twg.issues.* above,
        // which is the unrelated manuscript-level issue tracker.
        // journals.index is the picker (a coordinator can have >1 journal);
        // journals.issues.index is the per-journal list it links into.
        Route::get('/journals', [TwgController::class, 'journals'])->name('journals.index');
        Route::get('/journals/{journal}/issues', [PublicationIssueController::class, 'index'])->name('journals.issues.index');
    });

    // PUBLICATION ISSUE ROUTES (shared detail page + stage actions)
    // Not role-prefixed: EIC, TWG Coordinator, and PD all land on the same
    // issues.show page per issue, with PublicationIssuePolicy (in the
    // controller) gating which action panel is actually live for the
    // current user at the issue's current stage.
    Route::get('/issues/{issue}', [PublicationIssueController::class, 'show'])->name('issues.show');
    Route::post('/issues/{issue}/manuscripts', [PublicationIssueController::class, 'syncManuscripts'])->name('issues.manuscripts.sync');
    Route::get('/issues/{issue}/download-all', [PublicationIssueController::class, 'downloadAll'])->name('issues.download-all');
    Route::post('/issues/{issue}/layout', [PublicationIssueController::class, 'uploadLayout'])->name('issues.layout.upload');
    Route::post('/issues/{issue}/proof', [PublicationIssueController::class, 'uploadProof'])->name('issues.proof.upload');
    Route::post('/issues/{issue}/advance', [PublicationIssueController::class, 'advance'])->name('issues.advance');
    Route::post('/issues/{issue}/publish-date', [PublicationIssueController::class, 'setPublishDate'])->name('issues.publish-date.set');
    Route::post('/issues/{issue}/lock', [PublicationIssueController::class, 'toggleLock'])->name('issues.lock.toggle');
    Route::post('/issues/{issue}/go-live', [PublicationIssueController::class, 'goLive'])->name('issues.go-live');

    // NOTIFICATION ROUTES (Centralized)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/markAllAsRead', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::get('/notifications/{id}/redirect', [NotificationController::class, 'readAndRedirect'])->name('notifications.redirect');

    // ANNOTATION ROUTES
    Route::get('/manuscripts/{manuscript}/files/{file}/preview', [ManuscriptAnnotationController::class, 'preview'])->name('manuscripts.preview');
    Route::get('/manuscripts/{manuscript}/annotate/{file}',[ManuscriptAnnotationController::class, 'show'])->name('manuscripts.annotate');
    Route::get('/{manuscript}/annotations',[ManuscriptAnnotationController::class,'index'])->name('annotations.index');
    Route::post('/manuscripts/{manuscript}/files/{file}/annotations',[ManuscriptAnnotationController::class, 'store'])->name('annotations.store');
    Route::delete('/annotations/{annotation}', [ManuscriptAnnotationController::class, 'destroy']);


    Route::get('/manuscripts/files/{file}/stream/{filename?}', function ($fileId) {
        $file = \App\Models\ManuscriptFile::findOrFail($fileId);
        $path = $file->pdf_preview_path ?? $file->file_path;
        
        if (!Storage::disk('public')->exists($path)) {
            abort(404);
        }
        
        $fullPath = Storage::disk('public')->path($path);
        $filename = $file->original_name ?: basename($path);

        return response()->file($fullPath, [
            'Content-Disposition' => 'inline; filename="' . $filename . '"'
        ]);
    })->name('files.stream');

    Route::get('/reviewer/attachments/{attachment}/stream/{filename?}', function ($attachmentId) {
        $attachment = \App\Models\ReviewAttachment::findOrFail($attachmentId);
        
        $path = $attachment->pdf_preview_path ?? $attachment->file_path;
        
        if (!Storage::disk('public')->exists($path)) {
            abort(404);
        }
        
        $filename = $attachment->original_name ?: basename($path);

        return response()->file(Storage::disk('public')->path($path), [
            'Content-Disposition' => 'inline; filename="' . $filename . '"'
        ]);
    })->name('reviewer.attachment.stream');
});

// Routes for the invited staff member to set their password
Route::get('/invite/accept', [StaffInvitationController::class, 'showSetupForm'])->name('invite.accept');
Route::post('/invite/accept', [StaffInvitationController::class, 'completeRegistration'])->name('invite.complete');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';