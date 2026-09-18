<?php

namespace App\Http\Controllers\Twg;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Manuscript;
use App\Models\User;
use App\Notifications\ManuscriptNotification;
use Illuminate\Validation\Rule;

class TwgController extends Controller
{
    public const STAGES = [
        'twg_role_assignment'       => 'TWG Role Assignment',
        'copyediting_review'        => 'Copyediting Review',
        'typesetting_layout_review' => 'Typesetting & Layout Review',
        'final_proof_generation'    => 'Final Proof Generation',
        'ready_for_publication'     => 'Ready for Publication',
    ];

    /**
     * Sub-stages within the "Copyediting Review" production stage.
     *
     * awaiting_copyeditor -> in_review -> pending_author -> author_responded
     * -> approved -> completed (advances production_stage)
     *
     * returned_to_twg loops back to awaiting_copyeditor once the
     * TWG Coordinator reassigns the manuscript.
     *
     * Note: author_responded is reached whether the Author approves or
     * requests revisions (see AuthorWorkflowController::
     * submitCopyeditingReview) — either way the Coordinator sees the
     * Author's comment first and then decides whether to approve it
     * forward to Typesetting, send it back to the Copyeditor, or
     * forward it to the Author again.
     */
    public const COPYEDITING_SUBSTAGES = [
        'awaiting_copyeditor' => 'Awaiting Copyeditor',
        'in_review'           => 'In Progress',
        'pending_author'      => 'Pending Author Response',
        'author_responded'    => 'Author Responded',
        'returned_to_twg'     => 'Returned to TWG Coordinator',
        'approved'            => 'Approved',
        'completed'           => 'Completed',
    ];

    /**
     * Typesetting & Layout Review is TWG-internal — Typesetter and
     * Coordinator only, no Author leg (layout isn't the Author's call).
     */
    public const TYPESETTING_SUBSTAGES = [
        'awaiting_typesetter' => 'Awaiting Typesetter',
        'in_review'           => 'In Progress',
        'returned_to_twg'     => 'Returned to TWG Coordinator',
        'approved'            => 'Approved',
        'completed'           => 'Completed',
    ];

    /**
     * Final Proof Generation — Coordinator generates the camera-ready
     * proof and the Author gets one review pass on it (typos/formatting
     * only, not content). No Copyeditor/Typesetter equivalent here;
     * the Coordinator is the only TWG-side actor.
     *
     * null -> pending_author_review (Coordinator uploads/re-uploads)
     *   -> completed (Author approves — advances production_stage)
     *   -> needs_correction (Author flags it; loops back to null once
     *      the Coordinator re-uploads a corrected proof)
     */
    public const FINAL_PROOF_SUBSTAGES = [
        'pending_author_review' => 'Pending Author Review',
        'needs_correction'      => 'Needs Correction',
        'completed'             => 'Completed',
    ];

    /**
     * -----------------------------------------------------------------
     * Shared helpers
     * -----------------------------------------------------------------
     * The four workflow actions below (assignRoles, submitCopyediting-
     * Review, submitTypesettingReview, generateFinalProof) all repeat
     * the same handful of moves: check the caller is the Coordinator,
     * store an uploaded file as the next version, write a feedback/
     * history row, and — for file forwarding — reset-then-select which
     * files count as "current". Pulling those out here so the workflow
     * methods read as their actual state machines instead of repeating
     * this plumbing four times.
     */

    /**
     * Abort unless the current user is the TWG Coordinator for this
     * manuscript's journal.
     */
    private function authorizeCoordinator(
        Manuscript $manuscript,
        string $message = 'Only the TWG Coordinator can perform this action.'
    ): void {
        $isCoordinator = $manuscript->journal
            && $manuscript->journal->twg_coordinator_id === Auth::id();

        if (!$isCoordinator) {
            abort(403, $message);
        }
    }

    /**
     * Store an uploaded file as the next version of $type for this
     * manuscript — same versioning shape used for copyedited, typeset,
     * and final_proof uploads: look up the current max version for
     * that type, store the file, and record it one higher.
     */
    private function storeVersionedFile(
        Manuscript $manuscript,
        \Illuminate\Http\UploadedFile $file,
        string $type,
        string $folder,
        array $extra = []
    ) {
        $nextVersion = $manuscript->files()
            ->where('file_type', $type)
            ->max('version');

        return $manuscript->files()->create(array_merge([
            'file_type'     => $type,
            'file_path'     => $file->store($folder, 'public'),
            'original_name' => $file->getClientOriginalName(),
            'version'       => ($nextVersion ?? 0) + 1,
        ], $extra));
    }

    /**
     * Log a TWG-side feedback/history entry. Every workflow action in
     * this controller writes one of these to drive the sub-stage
     * history panels shown to the Coordinator/Copyeditor/Typesetter.
     */
    private function logFeedback(
        Manuscript $manuscript,
        string $stage,
        ?string $remarks,
        string $recommendation
    ): void {
        $manuscript->feedbacks()->create([
            'user_id'        => Auth::id(),
            'role_type'      => 'twg',
            'stage'          => $stage,
            'remarks'        => $remarks,
            'recommendation' => $recommendation,
        ]);
    }

    /**
     * TWG Coordinator Dashboard
     */
    public function index(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        // A TWG member reaching this route (e.g. via the "Back to
        // Dashboard" link on a manuscript workflow page) should still
        // see their own task queue, not the coordinator dashboard.
        if (!$user->hasRole('twg_coordinator') && $user->hasRole('twg_member')) {
            return $this->taskQueue($request);
        }

        // Manuscripts whose journal is assigned to this TWG Coordinator
        // and have reached production — including 'publication', so a
        // manuscript doesn't disappear from these counts the moment the PD
        // actually publishes it. It used to filter to stage='production'
        // only; PublicationIssueController::publish() flips stage to
        // 'publication' on every manuscript in the issue, which silently
        // dropped them from here with no way to click back in.
        $baseQuery = Manuscript::whereHas('journal', function ($q) use ($user) {
                $q->where('twg_coordinator_id', $user->id);
            })
            ->whereIn('stage', ['production', 'publication']);

        $totalCount = (clone $baseQuery)->count();

        $completedCount = (clone $baseQuery)
            ->where(
                'production_stage',
                'ready_for_publication'
            )
            ->count();

        $inProgressCount = $totalCount - $completedCount;

        $openIssuesCount = \App\Models\ManuscriptIssue::whereIn(
                'manuscript_id',
                (clone $baseQuery)->pluck('id')
            )
            ->where('status', '!=', 'resolved')
            ->count();

        // Group the coordinator's in-production manuscripts by journal so
        // different journals' manuscripts never show up mixed together in
        // one list (mirrors author/eic/editor dashboards).
        $journalFilter = $request->input('journal_search');

        $journalsQuery = \App\Models\Journal::where('twg_coordinator_id', $user->id)
            ->withCount([
                'manuscripts as total_manuscripts_count' => function ($q) {
                    $q->whereIn('stage', ['production', 'publication']);
                },
                'manuscripts as completed_count' => function ($q) {
                    $q->whereIn('stage', ['production', 'publication'])
                      ->where('production_stage', 'ready_for_publication');
                },
            ]);

        if ($journalFilter) {
            $journalsQuery->where('title', 'like', "%{$journalFilter}%");
        }

        $twgJournals = $journalsQuery->orderBy('title')->get();

        // in_progress isn't a stored count — it's whatever isn't completed —
        // so derive it per journal after the query the same way the top
        // metric cards above derive $inProgressCount.
        $twgJournals->each(function ($journal) {
            $journal->in_progress_count = $journal->total_manuscripts_count - $journal->completed_count;
        });

        return view('twg.dashboard', compact(
            'totalCount',
            'inProgressCount',
            'completedCount',
            'openIssuesCount',
            'twgJournals'
        ));
    }

    /**
     * List the TWG Coordinator's in-production manuscripts, scoped to a
     * single journal, so manuscripts from different journals never mix
     * (mirrors Author\JournalController::manuscripts(),
     * Eic\JournalController::manuscripts(), and
     * EditorController::journalManuscripts()).
     */
    public function journalManuscripts(Request $request, \App\Models\Journal $journal)
    {
        /** @var User $user */
        $user = Auth::user();

        abort_unless($journal->twg_coordinator_id === $user->id, 403, 'Only the TWG Coordinator for this journal can view its manuscripts.');

        $baseQuery = Manuscript::where('journal_id', $journal->id)
            ->whereIn('stage', ['production', 'publication']);

        $query = (clone $baseQuery)
            // Same working-queue behavior as the main TWG dashboard — once
            // published, a manuscript drops off this list (it's still
            // counted in the totals below, just not in the table).
            ->with([
                'journal',
                'user',
                'assignedCopyeditor',
                'assignedTypesetter',
            ])
            ->latest();

        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('reference_no', 'like', "%{$search}%");
            });
        }

        if ($request->filled('production_stage')) {
            $stageFilter = $request->input('production_stage');
            if ($stageFilter === 'published' || $stageFilter === 'publication') {
                $query->where('stage', 'publication');
            } else {
                $query->where('production_stage', $stageFilter);
            }
        }

        $list = $query->get();

        // Stage counters for this journal, unaffected by the search/stage
        // filters above so the cards always reflect the journal's full
        // totals.
        $totalCount = (clone $baseQuery)->count();

        $completedCount = (clone $baseQuery)
            ->where(function ($q) {
                $q->where('production_stage', 'ready_for_publication')
                    ->orWhere('stage', 'publication');
            })
            ->count();

        $inProgressCount = $totalCount - $completedCount;

        $openIssuesCount = \App\Models\ManuscriptIssue::whereIn(
                'manuscript_id',
                (clone $baseQuery)->pluck('id')
            )
            ->where('status', '!=', 'resolved')
            ->count();

        return view('twg.journals.manuscripts', compact(
            'journal',
            'list',
            'totalCount',
            'inProgressCount',
            'completedCount',
            'openIssuesCount'
        ));
    }

    /**
     * TWG Member Task Queue — journals containing manuscripts assigned to
     * the logged-in copyeditor or typesetter, grouped by journal (mirrors
     * index()'s "Manuscripts by Journal" section) so a member working
     * across multiple journals doesn't see everything mixed in one list.
     */
    public function taskQueue(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        // Same fix as index() above — include 'publication' so a
        // member's own completed work doesn't vanish from their counts
        // once the PD actually publishes it.
        $baseQuery = Manuscript::whereIn('stage', ['production', 'publication'])
            ->where(function ($q) use ($user) {
                $q->where('assigned_copyeditor_id', $user->id)
                    ->orWhere('assigned_typesetter_id', $user->id);
            });

        $totalCount = (clone $baseQuery)->count();

        $completedCount = (clone $baseQuery)
            ->where('production_stage', 'ready_for_publication')
            ->count();

        $inProgressCount = $totalCount - $completedCount;

        // Group this member's assigned manuscripts by journal.
        $journalFilter = $request->input('journal_search');

        $journalsQuery = \App\Models\Journal::whereIn(
                'id',
                (clone $baseQuery)->pluck('journal_id')->unique()
            )
            ->withCount([
                'manuscripts as total_manuscripts_count' => function ($q) use ($user) {
                    $q->whereIn('stage', ['production', 'publication'])
                      ->where(function ($q) use ($user) {
                          $q->where('assigned_copyeditor_id', $user->id)
                              ->orWhere('assigned_typesetter_id', $user->id);
                      });
                },
                'manuscripts as completed_count' => function ($q) use ($user) {
                    $q->whereIn('stage', ['production', 'publication'])
                      ->where('production_stage', 'ready_for_publication')
                      ->where(function ($q) use ($user) {
                          $q->where('assigned_copyeditor_id', $user->id)
                              ->orWhere('assigned_typesetter_id', $user->id);
                      });
                },
            ]);

        if ($journalFilter) {
            $journalsQuery->where('title', 'like', "%{$journalFilter}%");
        }

        $memberJournals = $journalsQuery->orderBy('title')->get();

        // in_progress isn't a stored count — derive it per journal the
        // same way $inProgressCount is derived above.
        $memberJournals->each(function ($journal) {
            $journal->in_progress_count = $journal->total_manuscripts_count - $journal->completed_count;
        });

        return view('twg.taskqueue', compact(
            'totalCount',
            'inProgressCount',
            'completedCount',
            'memberJournals'
        ));
    }

    /**
     * This member's assigned manuscripts, scoped to a single journal —
     * where the "View Manuscripts" card on twg.taskqueue routes to
     * (mirrors journalManuscripts() above, but scoped to the member's own
     * assignments rather than the Coordinator's whole journal).
     */
    public function taskQueueJournal(Request $request, \App\Models\Journal $journal)
    {
        /** @var User $user */
        $user = Auth::user();

        $baseQuery = Manuscript::where('journal_id', $journal->id)
            ->whereIn('stage', ['production', 'publication'])
            ->where(function ($q) use ($user) {
                $q->where('assigned_copyeditor_id', $user->id)
                    ->orWhere('assigned_typesetter_id', $user->id);
            });

        $query = (clone $baseQuery)
            // Same working-queue behavior as the coordinator's per-journal
            // list — once published, a manuscript drops off this table
            // (it's still counted in the totals below).
            ->with([
                'journal',
                'user',
                'assignedCopyeditor',
                'assignedTypesetter',
            ])
            ->latest();

        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('reference_no', 'like', "%{$search}%");
            });
        }

        if ($request->filled('production_stage')) {
            $stageFilter = $request->input('production_stage');
            if ($stageFilter === 'published' || $stageFilter === 'publication') {
                $query->where('stage', 'publication');
            } else {
                $query->where('production_stage', $stageFilter);
            }
        }

        $list = $query->get();

        $totalCount = (clone $baseQuery)->count();

        $completedCount = (clone $baseQuery)
            ->where(function ($q) {
                $q->where('production_stage', 'ready_for_publication')
                    ->orWhere('stage', 'publication');
            })
            ->count();
       
        $inProgressCount = $totalCount - $completedCount;

        return view('twg.journals.taskqueue', compact(
            'journal',
            'list',
            'totalCount',
            'inProgressCount',
            'completedCount'
        ));
    }


    /**
     * Show a manuscript workflow stage.
     */
    public function show(Manuscript $manuscript, $stage = null)
    {
        /** @var User $user */
        $user = Auth::user();

        $isCoordinatorForJournal =
            $manuscript->journal &&
            $manuscript->journal->twg_coordinator_id === $user->id;

        $isAssignedProductionMember =
            in_array($user->id, [
                $manuscript->assigned_copyeditor_id,
                $manuscript->assigned_typesetter_id,
            ], true);

        if (!$isCoordinatorForJournal && !$isAssignedProductionMember && !$user->hasRole('eic')) {
            abort(
                403,
                'Unauthorized access to this manuscript workflow.'
            );
        }
        
        $manuscript->load([
            'journal',
            'user',
            'files',
            'feedbacks.user',
            'assignedCopyeditor',
            'assignedTypesetter',
            'issues',
            'publicationIssue',
            'mlPredictions',
        ]);

        $eicNote = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'twg_endorsement')
            ->where('recommendation', '!=', 'not_endorse')
            ->sortByDesc('created_at')
            ->first();

        $productionFiles = $manuscript->files->where('is_selected', true);

        // FALLBACK
        if ($productionFiles->isEmpty()) {
            $productionFiles = $manuscript->files
                ->whereIn('file_type', ['manuscript', 'revision', 'copyedited'])
                ->sortByDesc('version');

            if ($productionFiles->isEmpty()) {
                $productionFiles = $manuscript->files;
            }
        }

        $copyeditingNote = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'twg_role_assignment')
            ->where('recommendation', 'copyediting_instruction')
            ->sortByDesc('created_at')
            ->first();

        $typesettingNote = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'twg_role_assignment')
            ->where('recommendation', 'typesetting_instruction')
            ->sortByDesc('created_at')
            ->first();

        $isCoordinator = $isCoordinatorForJournal;

        $rolesAssigned = !is_null($manuscript->assigned_copyeditor_id);

        // Copyediting sub-stage tracking
        $copyeditingSubstage = $manuscript->copyediting_substage ?? 'awaiting_copyeditor';

        $copyeditingSubstageLabel = self::COPYEDITING_SUBSTAGES[$copyeditingSubstage]
            ?? 'Awaiting Copyeditor';

        $isAssignedCopyeditor = $isAssignedProductionMember &&
            $user->id === $manuscript->assigned_copyeditor_id;

        $copyeditingHistory = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'copyediting_review')
            ->sortByDesc('created_at')
            ->values();

        // Latest file the Copyeditor uploaded and passed along for
        // the TWG Coordinator's copyediting review.
        $copyeditedFile = $manuscript->getLatestFile('copyedited');

        // Most recent note the Copyeditor left when marking the
        // manuscript "ready" (start_review) — shown to the Coordinator.
        $copyeditorNote = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'copyediting_review')
            ->where('recommendation', 'start_review')
            ->sortByDesc('created_at')
            ->first();

        // Full history of "start_review" notes the Copyeditor has left
        // across every round (start_review fires again each time the
        // manuscript loops back through awaiting_copyeditor after a
        // Return to TWG). Notes on earlier rounds would otherwise vanish
        // from view the moment a later round's note is empty — same gap
        // $authorFeedbackHistory and $copyeditingApprovalNote close for
        // the Author/Coordinator side.
        $copyeditorNoteHistory = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'copyediting_review')
            ->where('recommendation', 'start_review')
            ->sortByDesc('created_at')
            ->values();

        // The Author's most recent response (approve / needs revision)
        // to the copyedited file forwarded to them — shown to the
        // Coordinator once the manuscript comes back as author_responded.
        $authorFeedback = $manuscript->feedbacks
            ->where('role_type', 'author')
            ->where('stage', 'copyediting_review')
            ->sortByDesc('created_at')
            ->first();

        // Full history of the Author's past responses on the copyedited
        // file, oldest last — shown to the Coordinator so earlier revision
        // requests aren't lost from view once a later round comes back
        // (same pattern as $finalProofAuthorHistory below).
        $authorFeedbackHistory = $manuscript->feedbacks
            ->where('role_type', 'author')
            ->where('stage', 'copyediting_review')
            ->sortByDesc('created_at')
            ->values();

        // The Coordinator's own note when approving copyediting — kept
        // visible here even after the manuscript moves on to Typesetting,
        // since it's the one durable record of why an override happened
        // (see $isOverridingAuthorRevisionRequest in
        // submitCopyeditingReview()).
        $copyeditingApprovalNote = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'copyediting_review')
            ->where('recommendation', 'approve')
            ->sortByDesc('created_at')
            ->first();

        // Typesetting sub-stage tracking — same pattern as copyediting,
        // minus the Author leg.
        $typesettingSubstage = $manuscript->typesetting_substage ?? 'awaiting_typesetter';

        $typesettingSubstageLabel = self::TYPESETTING_SUBSTAGES[$typesettingSubstage]
            ?? 'Awaiting Typesetter';

        $isAssignedTypesetter = $isAssignedProductionMember &&
            $user->id === $manuscript->assigned_typesetter_id;

        $typesettingHistory = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'typesetting_review')
            ->sortByDesc('created_at')
            ->values();

        // The final copyedited file — what the Typesetter downloads to
        // start their work. Only exposed once copyediting has actually
        // been approved and production has genuinely advanced past it
        // (mirrors the same guard on AuthorWorkflowController::stage()).
        // Without this, the assigned Typesetter — who passes the access
        // check on this controller as soon as they're assigned, not
        // once copyediting finishes — could jump straight to this
        // stage's URL and see a draft the Coordinator hasn't cleared.
        $copyeditedFileForTypesetting = in_array($manuscript->production_stage, [
            'typesetting_layout_review',
            'final_proof_generation',
            'ready_for_publication',
        ], true)
            ? $manuscript->getLatestFile('copyedited')
            : null;

        // Latest file the Typesetter uploaded and passed along for the
        // TWG Coordinator's typesetting review.
        $typesetFile = $manuscript->getLatestFile('typeset');

        // Most recent note the Typesetter left when marking the
        // manuscript "ready" (start_review) — shown to the Coordinator.
        $typesetterNote = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'typesetting_review')
            ->where('recommendation', 'start_review')
            ->sortByDesc('created_at')
            ->first();

        // Full history of "start_review" notes the Typesetter has left
        // across every round — mirrors $copyeditorNoteHistory above, same
        // rationale: start_review fires again each time the manuscript
        // loops back through awaiting_typesetter after a Return to
        // Typesetter, and a note from an earlier round would otherwise be
        // lost the moment a later round's note is left blank.
        $typesetterNoteHistory = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'typesetting_review')
            ->where('recommendation', 'start_review')
            ->sortByDesc('created_at')
            ->values();

        // The Coordinator's own note when approving typesetting — mirrors
        // $copyeditingApprovalNote above, kept visible even after the
        // manuscript moves on to Final Proof Generation.
        $typesettingApprovalNote = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'typesetting_review')
            ->where('recommendation', 'approve')
            ->sortByDesc('created_at')
            ->first();

        // Final Proof Generation — the finished proof, once the
        // Coordinator has uploaded it, plus any note left at that time.
        $finalProofFile = $manuscript->getLatestFile('final_proof');

        $finalProofSubstage = $manuscript->final_proof_substage;

        $finalProofSubstageLabel = self::FINAL_PROOF_SUBSTAGES[$finalProofSubstage]
            ?? 'Not Yet Generated';

        // Note the Coordinator left when generating/re-generating the proof.
        $finalProofNote = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'final_proof_generation')
            ->where('recommendation', 'generated')
            ->sortByDesc('created_at')
            ->first();

        // The Author's most recent decision (approve / needs_correction)
        // on the generated proof.
        $authorProofFeedback = $manuscript->feedbacks
            ->where('role_type', 'author')
            ->where('stage', 'final_proof_generation')
            ->sortByDesc('created_at')
            ->first();

        // Full history of Author decisions on the proof, oldest last —
        // shown to the Coordinator so corrections aren't lost from view.
        $finalProofAuthorHistory = $manuscript->feedbacks
            ->where('role_type', 'author')
            ->where('stage', 'final_proof_generation')
            ->sortByDesc('created_at')
            ->values();

        // Default to wherever this manuscript's production actually is
        // (mirrors twg-tracker.blade.php's own production_stage ?? 'twg_role_assignment'
        // fallback) instead of always landing on Role Assignment. Without this,
        // every link that doesn't specify a stage explicitly — e.g. the
        // dashboard and task queue rows, which link via
        // route('twg.manuscripts.stage', $manuscript) with no stage segment —
        // sent the Coordinator/member back to Role Assignment even for a
        // manuscript already in Typesetting, Final Proof, or further along.
        $stage = $stage ?? ($manuscript->production_stage ?? 'twg_role_assignment');

        $viewName = 'twg.workflow.' .
            str_replace('_', '-', $stage);

        if (!view()->exists($viewName)) {
            $viewName = 'twg.workflow.twg-role-assignment';
            $stage = 'twg_role_assignment';
        }

        // Scoped to this journal's roster (journal_staff, role =
        // twg_member) instead of every twg_member in the app — mirrors
        // how the reviewer/editor pickers are scoped. The journal's own
        // TWG Coordinator is included too, since that's a 1:1 field on
        // Journal rather than a roster entry, and they should be able to
        // assign themselves as Copyeditor/Typesetter on their own journal.
        $twgMembers = $manuscript->journal
            ? $manuscript->journal->twgMemberRoster()
            : collect();

        if ($manuscript->journal && $manuscript->journal->twgCoordinator) {
            $twgMembers = $twgMembers
                ->push($manuscript->journal->twgCoordinator)
                ->unique('id');
        }

        $twgMembers = $twgMembers->map(function (User $member) {
            $member->active_workload = Manuscript::where(function ($q) {
                    $q->whereNull('production_stage')
                        ->orWhere('production_stage', '!=', 'ready_for_publication');
                })
                ->where(function ($q) use ($member) {
                    $q->where('assigned_copyeditor_id', $member->id)
                        ->orWhere('assigned_typesetter_id', $member->id);
                })
                ->count();

            return $member;
        });

        return view(
            $viewName,
            compact(
                'manuscript',
                'stage',
                'twgMembers',
                'eicNote',
                'productionFiles',
                'copyeditingNote',
                'typesettingNote',
                'isCoordinator',
                'rolesAssigned',
                'copyeditingSubstage',
                'copyeditingSubstageLabel',
                'isAssignedCopyeditor',
                'copyeditingHistory',
                'copyeditedFile',
                'copyeditorNote',
                'copyeditorNoteHistory',
                'authorFeedback',
                'authorFeedbackHistory',
                'copyeditingApprovalNote',
                'typesettingSubstage',
                'typesettingSubstageLabel',
                'isAssignedTypesetter',
                'typesettingHistory',
                'copyeditedFileForTypesetting',
                'typesetFile',
                'typesetterNote',
                'typesetterNoteHistory',
                'typesettingApprovalNote',
                'finalProofFile',
                'finalProofSubstage',
                'finalProofSubstageLabel',
                'finalProofNote',
                'authorProofFeedback',
                'finalProofAuthorHistory'
            )
        );
    }

    /**
     * Assign Copyeditor and Typesetter.
     */
    public function assignRoles(
        Request $request,
        Manuscript $manuscript,
        \App\Services\MlPredictionService $mlService
    ) {
        if (
            !$manuscript->journal ||
            $manuscript->journal->twg_coordinator_id !== Auth::id()
        ) {
            abort(403, 'Only the assigned TWG Coordinator can assign roles.');
        }

        // Eligible pool mirrors the one shown in show(): this journal's
        // twg_member roster plus its own TWG Coordinator (who's allowed
        // to self-assign as Copyeditor/Typesetter). Rejects a tampered
        // request that picks someone outside that pool even though the
        // UI only offers roster members.
        $eligibleIds = $manuscript->journal->twgMemberRoster()
            ->push($manuscript->journal->twgCoordinator)
            ->filter()
            ->pluck('id')
            ->unique()
            ->all();

        $request->validate([
            'assigned_copyeditor_id' => ['required', 'exists:users,id', Rule::in($eligibleIds)],
            'assigned_typesetter_id' => ['required', 'exists:users,id', Rule::in($eligibleIds)],
            'copyediting_note'      => 'nullable|string|max:2000',
            'typesetting_note'      => 'nullable|string|max:2000',
        ], [
            'assigned_copyeditor_id.in' => 'Selected copyeditor is not on this journal\'s TWG roster.',
            'assigned_typesetter_id.in' => 'Selected typesetter is not on this journal\'s TWG roster.',
        ]);

        if (!is_null($manuscript->assigned_copyeditor_id)) {
            return redirect()
                ->route('twg.manuscripts.stage', [$manuscript, 'twg_role_assignment'])
                ->with('error', 'Roles have already been assigned for this manuscript and cannot be changed.');
        }

        $manuscript->update([
            'assigned_copyeditor_id' => $request->assigned_copyeditor_id,
            'assigned_typesetter_id' => $request->assigned_typesetter_id,
            'production_stage'       => 'copyediting_review',
            'copyediting_substage'   => 'awaiting_copyeditor',
        ]);

        $ceWorkload = Manuscript::where('assigned_copyeditor_id', $request->assigned_copyeditor_id)
            ->where(function ($q) {
                $q->whereNull('production_stage')
                    ->orWhere('production_stage', '!=', 'ready_for_publication');
            })
            ->count();

        $tsWorkload = Manuscript::where('assigned_typesetter_id', $request->assigned_typesetter_id)
            ->where(function ($q) {
                $q->whereNull('production_stage')
                    ->orWhere('production_stage', '!=', 'ready_for_publication');
            })
            ->count();

        // Tumawag sa ML service — ito na ang kusang magsesave sa ml_predictions table (stage = 'production')
        $mlService->getProductionPrediction($manuscript, $ceWorkload, $tsWorkload);

        if ($request->filled('copyediting_note')) {
            $manuscript->feedbacks()->create([
                'user_id'        => Auth::id(),
                'role_type'      => 'twg',
                'stage'          => 'twg_role_assignment',
                'remarks'        => $request->copyediting_note,
                'recommendation' => 'copyediting_instruction',
            ]);
        }

        if ($request->filled('typesetting_note')) {
            $manuscript->feedbacks()->create([
                'user_id'        => Auth::id(),
                'role_type'      => 'twg',
                'stage'          => 'twg_role_assignment',
                'remarks'        => $request->typesetting_note,
                'recommendation' => 'typesetting_instruction',
            ]);
        }

        /*
         * Notify Copyeditor
         */
        $copyeditor = User::find(
            $request->assigned_copyeditor_id
        );

        if ($copyeditor) {
            $message = "You've been assigned as Copyeditor to manuscript {$manuscript->reference_no} ({$manuscript->title}).";

            if ($request->filled('copyediting_note')) {
                $message .= " TWG Coordinator instruction: {$request->copyediting_note}";
            }

            $copyeditor->notify(
                new ManuscriptNotification(
                    $message,
                    route(
                        'twg.manuscripts.stage',
                        [$manuscript, 'copyediting_review']
                    )
                )
            );
        }

        /*
         * Notify Typesetter
         */
        $typesetter = User::find(
            $request->assigned_typesetter_id
        );

        if ($typesetter) {
            $message = "You've been assigned as Typesetter to manuscript {$manuscript->reference_no} ({$manuscript->title}).";

            if ($request->filled('typesetting_note')) {
                $message .= " TWG Coordinator instruction: {$request->typesetting_note}";
            }

            $typesetter->notify(
                new ManuscriptNotification(
                    $message,
                    route(
                        'twg.manuscripts.stage',
                        [$manuscript, 'typesetting_layout_review']
                    )
                )
            );
        }

        return redirect()
            ->route(
                'twg.manuscripts.stage',
                [$manuscript, 'copyediting_review']
            )
            ->with(
                'success',
                'TWG roles assigned. Moved to Copyediting Review.'
            );
    }


    /**
     * Advance the manuscript through the Copyediting Review
     * sub-stage state machine.
     *
     * awaiting_copyeditor -> in_review -> pending_author ->
     * author_responded -> approved -> completed (production stage
     * advances to typesetting_layout_review)
     *
     * Once the Copyeditor marks the manuscript "ready" (in_review),
     * the TWG Coordinator reviews the passed-along file and decides
     * whether to forward it to the Author (pending_author) or return
     * it to the Copyeditor with notes (returned_to_twg — a transient
     * status that resolves straight back to awaiting_copyeditor).
     */
    public function submitCopyeditingReview(
        Request $request,
        Manuscript $manuscript
    ) {
        /** @var User $user */
        $user = Auth::user();

        $isCoordinator = $manuscript->journal &&
            $manuscript->journal->twg_coordinator_id === $user->id;

        $isAssignedCopyeditor = $user->id === $manuscript->assigned_copyeditor_id;

        $currentSubstage = $manuscript->copyediting_substage ?? 'awaiting_copyeditor';

        // The Author's most recent response, if any — used below to detect
        // whether an "approve" would be overriding an explicit "needs
        // revision" from the Author rather than just closing out a routine
        // review. Same lookup TwgController::show() uses to render it.
        $authorFeedback = $manuscript->feedbacks
            ->where('role_type', 'author')
            ->where('stage', 'copyediting_review')
            ->sortByDesc('created_at')
            ->first();

        // Mirrors the required_if pattern already used for the EIC's TWG
        // Endorsement decision (see EicDashboardController::submitEndorsement):
        // the routine path stays optional, but overriding an explicit
        // contested signal requires a justification on record. Two cases
        // count as an override: approving from 'author_responded' when the
        // Author's reply was "needs revision", and approving straight from
        // 'in_review' — which by definition skips showing the Author the
        // current copyedited file at all (either they asked for changes
        // last round and this is the fixed version going out unseen, or
        // the manuscript never went to them in the first place).
        $isOverridingAuthorRevisionRequest =
            $request->action === 'approve' &&
            (
                $currentSubstage === 'in_review'
                || ($currentSubstage === 'author_responded' && $authorFeedback?->recommendation === 'author_needs_revision')
            );

        $request->validate([
            'action'          => 'required|in:start_review,forward_to_author,return_to_twg,approve',
            'remarks'         => $isOverridingAuthorRevisionRequest
                ? 'required|string|max:2000'
                : 'nullable|string|max:2000',
            // Required on start_review: this is the Copyeditor's only chance
            // to attach the copyedited file — "Forward to Author" has no
            // upload field of its own, so skipping this leaves the Author
            // with nothing to review, silently.
            'copyedited_file' => $request->action === 'start_review'
                ? 'required|file|mimes:pdf,doc,docx|max:20480'
                : 'nullable|file|mimes:pdf,doc,docx|max:20480',
        ], [
            'remarks.required' => 'The Author asked for revisions on this manuscript — please explain why you\'re approving it anyway before it moves to Typesetting.',
            'copyedited_file.required' => 'Please attach the copyedited file before marking this manuscript as ready — the Author won\'t be able to review it otherwise.',
        ]);

        // action => [required current substage(s), next substage, who can act]
        // Note: "who can act" is enforced below via the Spatie roles already
        // gating the /twg route group (twg_coordinator|twg_member), narrowed
        // per-action to the specific assigned Copyeditor or the journal's
        // TWG Coordinator.
        $transitions = [
            'start_review'           => ['awaiting_copyeditor', 'in_review', 'copyeditor'],
            'forward_to_author'      => ['in_review,author_responded', 'pending_author', 'coordinator'],
            'return_to_twg'          => ['in_review,author_responded', 'returned_to_twg', 'coordinator'],
            // Reachable from both 'author_responded' (normal path — after
            // the Author has seen and responded to the file) and 'in_review'
            // (Coordinator sign-off without sending back to the Author
            // again, e.g. for a minor fix after a revision round). The
            // 'in_review' path is always treated as an override — see
            // $isOverridingAuthorRevisionRequest above — since it means
            // the Author never confirmed the current file, so remarks are
            // mandatory there too.
            'approve'                => ['author_responded,in_review', 'approved', 'coordinator'],
        ];

        $action = $request->action;
        [$requiredSubstages, $nextSubstage, $actor] = $transitions[$action];
        $allowedSubstages = explode(',', $requiredSubstages);

        if (!in_array($currentSubstage, $allowedSubstages, true)) {
            return redirect()
                ->route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
                ->with('error', 'That action is no longer available for the current copyediting status.');
        }

        if ($actor === 'copyeditor' && !$isAssignedCopyeditor) {
            abort(403, 'Only the assigned Copyeditor can perform this action.');
        }

        if ($actor === 'coordinator' && !$isCoordinator) {
            abort(403, 'Only the TWG Coordinator can perform this action.');
        }

        // Guard against forwarding a manuscript to the Author with no
        // file to send at all — e.g. manuscripts that reached
        // 'in_review' before the upload became required on start_review.
        // The Author's view reads whatever is latest via
        // getLatestFile('copyedited'), so this is satisfied by either an
        // existing copyedited file or a new one attached on this request
        // — no picker, no is_selected bookkeeping needed.
        if ($action === 'forward_to_author'
            && !$request->hasFile('copyedited_file')
            && !$manuscript->getLatestFile('copyedited')) {
            return redirect()
                ->route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
                ->with('error', 'No copyedited file has been attached to this manuscript yet. Ask the assigned Copyeditor to upload one before forwarding it to the Author.');
        }

        // Optional file upload — e.g. the Copyeditor's working file
        // attached when marking the manuscript as ready, or a
        // last-minute replacement attached on the Forward to Author
        // modal. Either way it becomes the new latest 'copyedited'
        // version, which is all getLatestFile('copyedited') needs to
        // pick it up on the Author side automatically.
        if ($request->hasFile('copyedited_file')) {
            $this->storeVersionedFile(
                $manuscript,
                $request->file('copyedited_file'),
                'copyedited',
                'manuscripts/copyediting'
            );
        }

        $this->logFeedback($manuscript, 'copyediting_review', $request->remarks, $action);

        $manuscript->update([
            'copyediting_substage' => $nextSubstage,
        ]);

        // "approved" is a transient status — immediately finalize
        // the sub-stage and advance the manuscript to Typesetting.
        if ($nextSubstage === 'approved') {

            $manuscript->update([
                'copyediting_substage' => 'completed',
                'production_stage'     => 'typesetting_layout_review',
                'typesetting_substage' => 'awaiting_typesetter',
            ]);

            if ($manuscript->assignedTypesetter) {
                $manuscript->assignedTypesetter->notify(
                    new ManuscriptNotification(
                        "Manuscript {$manuscript->reference_no} has passed copyediting review and is ready for typesetting and layout review.",
                        route(
                            'twg.manuscripts.stage',
                            [$manuscript, 'typesetting_layout_review']
                        )
                    )
                );
            }

            // Keep the Author informed regardless of which path led here —
            // previously they were only notified when *they* were the one
            // who approved (see AuthorWorkflowController). If the
            // Coordinator approves directly, or overrides an explicit
            // "needs revision" from the Author, the Author still deserves
            // to know their manuscript moved forward — and, in the
            // override case specifically, why the Coordinator proceeded
            // despite their request.
            if ($manuscript->user) {
                $authorMessage = $isOverridingAuthorRevisionRequest
                    ? "The TWG Coordinator has completed copyediting review for your manuscript {$manuscript->reference_no}, which has moved to Typesetting & Layout Review. Regarding your revision request: {$request->remarks}"
                    : "Your manuscript {$manuscript->reference_no} has completed copyediting review and has moved to Typesetting & Layout Review.";

                $manuscript->user->notify(
                    new ManuscriptNotification(
                        $authorMessage,
                        route('author.manuscripts.stage', [$manuscript, 'copyediting_review'])
                    )
                );
            }

            return redirect()
                ->route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
                ->with('success', 'Copyediting approved. Manuscript moved to Typesetting & Layout Review.');
        }

        // "returned_to_twg" is also transient — the Coordinator's notes
        // go straight back to the assigned Copyeditor for another pass.
        if ($nextSubstage === 'returned_to_twg') {

            $manuscript->update([
                'copyediting_substage' => 'awaiting_copyeditor',
            ]);

            if ($manuscript->assignedCopyeditor) {
                $manuscript->assignedCopyeditor->notify(
                    new ManuscriptNotification(
                        "Manuscript {$manuscript->reference_no} was returned by the TWG Coordinator with notes. Please review and resubmit.",
                        route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
                    )
                );
            }

            return redirect()
                ->route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
                ->with('success', 'Manuscript returned to the Copyeditor with your notes.');
        }

        // Notify the Author once the Coordinator forwards the
        // copyedited manuscript to them for review.
        if ($nextSubstage === 'pending_author' && $manuscript->user) {
            $manuscript->user->notify(
                new ManuscriptNotification(
                    "Your manuscript {$manuscript->reference_no} has been copyedited and forwarded to you for review.",
                    route('author.manuscripts.stage', [$manuscript, 'copyediting_review'])
                )
            );
        }

        $successMessage = match($nextSubstage) {
            'pending_author'   => 'Manuscript forwarded to the Author for review.',
            'author_responded' => 'Manuscript marked as responded by the Author.',
            'in_review'        => 'Manuscript marked as ready for copyediting review.',
            default            => self::COPYEDITING_SUBSTAGES[$nextSubstage] . '.',
        };

        return redirect()
            ->route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
            ->with('success', $successMessage);
    }


    /**
     * Pull a manuscript back from Typesetting & Layout Review into
     * Copyediting Review.
     *
     * Safety valve in case something is missed before the manuscript
     * reaches Final Proof Generation. Only available while the
     * manuscript is still sitting in Typesetting & Layout Review —
     * once the Typesetter has approved it forward, this door closes.
     */
    public function revertToCopyediting(
        Request $request,
        Manuscript $manuscript
    ) {
        $this->authorizeCoordinator($manuscript);

        if ($manuscript->production_stage !== 'typesetting_layout_review') {
            return redirect()
                ->route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
                ->with('error', 'This manuscript is no longer in Typesetting & Layout Review, so it can no longer be pulled back.');
        }

        $request->validate([
            'remarks' => 'required|string|max:2000',
        ]);

        $this->logFeedback($manuscript, 'copyediting_review', $request->remarks, 'reverted_to_copyediting');

        $manuscript->update([
            'production_stage'      => 'copyediting_review',
            'copyediting_substage'  => 'awaiting_copyeditor',
            'typesetting_substage'  => null,
        ]);

        if ($manuscript->assignedCopyeditor) {
            $manuscript->assignedCopyeditor->notify(
                new ManuscriptNotification(
                    "Manuscript {$manuscript->reference_no} was pulled back from Typesetting & Layout Review for further copyediting revisions. See the Coordinator's notes.",
                    route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
                )
            );
        }

        if ($manuscript->assignedTypesetter) {
            $manuscript->assignedTypesetter->notify(
                new ManuscriptNotification(
                    "Manuscript {$manuscript->reference_no} was pulled back to Copyediting Review and is no longer ready for typesetting.",
                    route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
                )
            );
        }

        return redirect()
            ->route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
            ->with('success', 'Manuscript pulled back to Copyediting Review and sent to the Copyeditor for revision.');
    }


    /**
     * Pull a manuscript back from Final Proof Generation into
     * Typesetting & Layout Review.
     *
     * Mirrors revertToCopyediting() above — same safety-valve rationale,
     * one stage later: once the proof is generated the Author reviews
     * it directly, so if a layout issue is spotted at that point the
     * Coordinator needs a way to send it back to the Typesetter without
     * it having ever gone through Typesetting review a second time.
     * Only available while the manuscript is still sitting in Final
     * Proof Generation — once the Author has approved the proof, this
     * door closes the same way revertToCopyediting's does at Typesetting.
     */
    public function revertToTypesetting(
        Request $request,
        Manuscript $manuscript
    ) {
        $this->authorizeCoordinator($manuscript);

        if ($manuscript->production_stage !== 'final_proof_generation') {
            return redirect()
                ->route('twg.manuscripts.stage', [$manuscript, 'typesetting_layout_review'])
                ->with('error', 'This manuscript is no longer in Final Proof Generation, so it can no longer be pulled back.');
        }

        $request->validate([
            'remarks' => 'required|string|max:2000',
        ]);

        $this->logFeedback($manuscript, 'typesetting_review', $request->remarks, 'reverted_to_typesetting');

        $manuscript->update([
            'production_stage'      => 'typesetting_layout_review',
            'typesetting_substage'  => 'awaiting_typesetter',
            'final_proof_substage'  => null,
        ]);

        if ($manuscript->assignedTypesetter) {
            $manuscript->assignedTypesetter->notify(
                new ManuscriptNotification(
                    "Manuscript {$manuscript->reference_no} was pulled back from Final Proof Generation for further typesetting revisions. See the Coordinator's notes.",
                    route('twg.manuscripts.stage', [$manuscript, 'typesetting_layout_review'])
                )
            );
        }

        return redirect()
            ->route('twg.manuscripts.stage', [$manuscript, 'typesetting_layout_review'])
            ->with('success', 'Manuscript pulled back to Typesetting & Layout Review and sent to the Typesetter for revision.');
    }


    /**
     * Submit Typesetting & Layout Review.
     */
    public function submitTypesettingReview(
        Request $request,
        Manuscript $manuscript
    ) {
        /** @var User $user */
        $user = Auth::user();

        $isCoordinator = $manuscript->journal &&
            $manuscript->journal->twg_coordinator_id === $user->id;

        $isAssignedTypesetter = $user->id === $manuscript->assigned_typesetter_id;

        $currentSubstage = $manuscript->typesetting_substage ?? 'awaiting_typesetter';

        // Typesetting & Layout Review — same shape as Copyediting Review,
        // minus the Author leg (layout isn't the Author's call):
        // awaiting_typesetter -> in_review -> approved -> completed
        // (returned_to_twg loops back to awaiting_typesetter)
        //
        // action => [required current substage(s), next substage, who can act]
        $transitions = [
            'start_review'  => ['awaiting_typesetter', 'in_review', 'typesetter'],
            'return_to_twg' => ['in_review', 'returned_to_twg', 'coordinator'],
            'approve'       => ['in_review', 'approved', 'coordinator'],
        ];

        $request->validate([
            'action'          => 'required|in:start_review,return_to_twg,approve',
            'remarks'         => 'nullable|string|max:2000',
            // Required on start_review: mirrors copyedited_file above — this
            // is the Typesetter's only chance to attach the typeset file,
            // and skipping it leaves the Coordinator with nothing to review.
            'typeset_file'    => $request->action === 'start_review'
                ? 'required|file|mimes:pdf,doc,docx|max:20480'
                : 'nullable|file|mimes:pdf,doc,docx|max:20480',
        ], [
            'typeset_file.required' => 'Please attach the typeset file before marking this manuscript as ready — the TWG Coordinator won\'t have anything to review otherwise.',
        ]);

        $action = $request->action;
        [$requiredSubstages, $nextSubstage, $actor] = $transitions[$action];
        $allowedSubstages = explode(',', $requiredSubstages);

        if (!in_array($currentSubstage, $allowedSubstages, true)) {
            return redirect()
                ->route('twg.manuscripts.stage', [$manuscript, 'typesetting_layout_review'])
                ->with('error', 'That action is no longer available for the current typesetting status.');
        }

        if ($actor === 'typesetter' && !$isAssignedTypesetter) {
            abort(403, 'Only the assigned Typesetter can perform this action.');
        }

        if ($actor === 'coordinator' && !$isCoordinator) {
            abort(403, 'Only the TWG Coordinator can perform this action.');
        }

        // "return_to_twg" requires a reason — the Typesetter needs to know
        // what to fix, same rule as Copyediting Review.
        if ($action === 'return_to_twg' && !$request->filled('remarks')) {
            return back()
                ->withErrors(['remarks' => 'Please explain what needs to be revised before sending this back to the Typesetter.'])
                ->withInput();
        }

        if ($action === 'start_review' && $request->hasFile('typeset_file')) {
            $this->storeVersionedFile(
                $manuscript,
                $request->file('typeset_file'),
                'typeset',
                'manuscripts/typeset',
                ['is_selected' => true]
            );
        }

        $this->logFeedback($manuscript, 'typesetting_review', $request->remarks, $action);

        // "approved" is a transient status — immediately finalize the
        // sub-stage and advance the manuscript to Final Proof Generation.
        if ($nextSubstage === 'approved') {

            $manuscript->update([
                'typesetting_substage' => 'completed',
                'production_stage'     => 'final_proof_generation',
            ]);

            if ($manuscript->user) {
                $manuscript->user->notify(
                    new ManuscriptNotification(
                        "Your manuscript {$manuscript->reference_no} has completed typesetting and layout review and has moved to Final Proof Generation.",
                        route('author.manuscripts.stage', [$manuscript, 'final_proof_generation'])
                    )
                );
            }

            return redirect()
                ->route('twg.manuscripts.stage', [$manuscript, 'typesetting_layout_review'])
                ->with('success', 'Typesetting approved. Manuscript moved to Final Proof Generation.');
        }

        // "returned_to_twg" is transient — loop straight back to
        // awaiting_typesetter for another pass.
        if ($nextSubstage === 'returned_to_twg') {
            $nextSubstage = 'awaiting_typesetter';
        }

        $manuscript->update([
            'typesetting_substage' => $nextSubstage,
        ]);

        if ($action === 'return_to_twg' && $manuscript->assignedTypesetter) {
            $manuscript->assignedTypesetter->notify(
                new ManuscriptNotification(
                    "Manuscript {$manuscript->reference_no} was returned to you by the TWG Coordinator for typesetting revisions.",
                    route('twg.manuscripts.stage', [$manuscript, 'typesetting_layout_review'])
                )
            );
        }

        if ($action === 'start_review' && $manuscript->journal?->twgCoordinator) {
            $manuscript->journal->twgCoordinator->notify(
                new ManuscriptNotification(
                    "Manuscript {$manuscript->reference_no} is ready for your typesetting review.",
                    route('twg.manuscripts.stage', [$manuscript, 'typesetting_layout_review'])
                )
            );
        }

        $flashMessages = [
            'start_review'  => 'Manuscript marked ready and forwarded to the TWG Coordinator for review.',
        ];

        $redirect = redirect()
            ->route('twg.manuscripts.stage', [$manuscript, 'typesetting_layout_review']);

        if (isset($flashMessages[$action])) {
            $redirect->with('success', $flashMessages[$action]);
        }

        return $redirect;
    }


    /**
     * Coordinator: Upload / Re-upload the Final Proof.
     *
     * Allowed when the stage hasn't started yet (no substage) or when
     * the Author flagged the last proof as needing correction — either
     * way this (re)generates the proof and sends it to the Author for
     * their review pass. It does NOT advance production_stage on its
     * own; that only happens once the Author approves (see
     * AuthorWorkflowController::submitFinalProofReview).
     */
    public function generateFinalProof(
        Request $request,
        Manuscript $manuscript
    ) {
        $this->authorizeCoordinator($manuscript, 'Only the TWG Coordinator can generate the final proof.');

        if ($manuscript->production_stage !== 'final_proof_generation') {
            return redirect()
                ->route('twg.manuscripts.stage', [$manuscript, 'final_proof_generation'])
                ->with('error', 'This manuscript is not currently awaiting final proof generation.');
        }

        $currentSubstage = $manuscript->final_proof_substage;

        if (!in_array($currentSubstage, [null, 'needs_correction'], true)) {
            return redirect()
                ->route('twg.manuscripts.stage', [$manuscript, 'final_proof_generation'])
                ->with('error', 'A proof has already been generated and is currently with the Author for review.');
        }

        $request->validate([
            'proof_file'    => 'required|file|mimes:pdf|max:20480',
            'remarks'       => 'nullable|string|max:2000',
        ]);

        $this->storeVersionedFile(
            $manuscript,
            $request->file('proof_file'),
            'final_proof',
            'manuscripts/proofs',
            ['is_selected' => true]
        );

        $this->logFeedback($manuscript, 'final_proof_generation', $request->remarks, 'generated');

        // DOI / volume / issue number / starting page / publication date are
        // no longer set here. Those are issue-batch decisions — they depend
        // on which other manuscripts share the same issue and what order
        // they're released in, which the Coordinator can't see from a
        // single manuscript's final-proof screen. The Publication Director
        // assigns them for every manuscript in an issue at once, at actual
        // publish time (see PublicationIssueController::publish()).
        $manuscript->update([
            'final_proof_substage' => 'pending_author_review',
        ]);

        if ($manuscript->user) {
            $message = $currentSubstage === 'needs_correction'
                ? "A corrected final proof for your manuscript {$manuscript->reference_no} is ready for your review."
                : "The final proof for your manuscript {$manuscript->reference_no} is ready for your review.";

            $manuscript->user->notify(
                new ManuscriptNotification(
                    $message,
                    route('author.manuscripts.stage', [$manuscript, 'final_proof_generation'])
                )
            );
        }

        return redirect()
            ->route('twg.manuscripts.stage', [$manuscript, 'final_proof_generation'])
            ->with('success', 'Final proof sent to the Author for review.');
    }
}