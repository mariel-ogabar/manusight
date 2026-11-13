<?php

namespace App\Http\Controllers\Twg;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Manuscript;
use App\Models\User;
use App\Notifications\ManuscriptNotification;
use Illuminate\Validation\Rule;
use App\Models\MlPrediction;

class TwgController extends Controller
{
    public const STAGES = [
        'twg_role_assignment'       => 'TWG Role Assignment',
        'copyediting_review'        => 'Copyediting Review',
        'typesetting_layout_review' => 'Typesetting & Layout Review',
        'final_proof_generation'    => 'Final Proof Generation',
        'ready_for_publication'     => 'Ready for Publication',
    ];

    public const COPYEDITING_SUBSTAGES = [
        'awaiting_copyeditor' => 'Awaiting Copyeditor',
        'in_review'           => 'In Progress',
        'pending_author'      => 'Pending Author Response',
        'author_responded'    => 'Author Responded',
        'returned_to_twg'     => 'Returned to TWG Coordinator',
        'approved'            => 'Approved',
        'completed'           => 'Completed',
    ];

    public const TYPESETTING_SUBSTAGES = [
        'awaiting_typesetter' => 'Awaiting Typesetter',
        'in_review'           => 'In Progress',
        'returned_to_twg'     => 'Returned to TWG Coordinator',
        'approved'            => 'Approved',
        'completed'           => 'Completed',
    ];

    public const FINAL_PROOF_SUBSTAGES = [
        'pending_author_review' => 'Pending Author Review',
        'needs_correction'      => 'Needs Correction',
        'completed'             => 'Completed',
    ];

    /**
     * Abort unless the current user is the TWG Coordinator for this manuscript's journal.
     */
    private function authorizeCoordinator(
        Manuscript $manuscript,
        string $message = 'Only the TWG Coordinator can perform this action.'
    ): void {
        $isCoordinator = $manuscript->journal
            && (int) $manuscript->journal->twg_coordinator_id === (int) Auth::id();

        if (!$isCoordinator) {
            abort(403, $message);
        }
    }

    /**
     * Store an uploaded file as the next version.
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
     * Log a TWG-side feedback/history entry.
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
     * The workflow stage that belongs to the viewer's assigned production role
     * and whether production_stage has already unlocked it.
     *
     * When the viewer holds several roles, the furthest unlocked stage wins
     * (that is where their work currently is). Returns [?string, bool].
     */
    private function memberStageFor(Manuscript $manuscript, User $user): array
    {
        $uid = (int) $user->id;
        $keys = array_keys(self::STAGES);
        $currentIndex = array_search($manuscript->production_stage ?? 'twg_role_assignment', $keys, true);
        $currentIndex = $currentIndex === false ? 0 : $currentIndex;

        $roleStages = [
            'assigned_copyeditor_id'  => 'copyediting_review',
            'assigned_typesetter_id'  => 'typesetting_layout_review',
            'assigned_proofreader_id' => 'final_proof_generation',
        ];

        $best = null;
        $bestUnlocked = false;

        foreach ($roleStages as $column => $stageKey) {
            if ($manuscript->{$column} === null || (int) $manuscript->{$column} !== $uid) {
                continue;
            }

            $unlocked = array_search($stageKey, $keys, true) <= $currentIndex;

            // Prefer an unlocked stage; among unlocked ones prefer the furthest.
            if ($best === null
                || ($unlocked && !$bestUnlocked)
                || ($unlocked && $bestUnlocked)
            ) {
                $best = $stageKey;
                $bestUnlocked = $unlocked;
            }
        }

        return [$best, $bestUnlocked];
    }

    /**
     * Whether the "upload + Mark as Ready" form should render for this viewer on
     * the Copyediting / Typesetting stage, and - when it should not - the exact
     * reason, for the amber notice.
     *
     * @return array{visible: bool, reason: ?string}
     */
    private function passOnFormState(Manuscript $manuscript, User $user, string $role): array
    {
        $isCopyeditor = $role === 'copyeditor';

        $roleLabel  = $isCopyeditor ? 'Copyeditor' : 'Typesetter';
        $stageKey   = $isCopyeditor ? 'copyediting_review' : 'typesetting_layout_review';
        $assignedId = $isCopyeditor ? $manuscript->assigned_copyeditor_id : $manuscript->assigned_typesetter_id;
        $assignee   = $isCopyeditor ? $manuscript->assignedCopyeditor : $manuscript->assignedTypesetter;
        $substage   = $isCopyeditor
            ? ($manuscript->copyediting_substage ?? 'awaiting_copyeditor')
            : ($manuscript->typesetting_substage ?? 'awaiting_typesetter');
        $awaiting   = $isCopyeditor ? 'awaiting_copyeditor' : 'awaiting_typesetter';
        $labels     = $isCopyeditor ? self::COPYEDITING_SUBSTAGES : self::TYPESETTING_SUBSTAGES;

        $isCoordinator = $manuscript->journal
            && (int) $manuscript->journal->twg_coordinator_id === (int) $user->id;
        $isAssigned = $assignedId !== null && (int) $assignedId === (int) $user->id;

        // The upload + "Mark as Ready" form belongs to the assignee of this stage
        // only. A TWG Coordinator who is NOT the assigned Copyeditor/Typesetter
        // reviews the assignee's file instead of uploading one, so the form (and
        // the "wrong account" notice) is not shown to them.
        if (!$isAssigned && $isCoordinator) {
            return ['visible' => false, 'reason' => null];
        }

        if (!$isAssigned) {
            if ($assignedId === null) {
                return ['visible' => false, 'reason' => "Not assigned: no {$roleLabel} has been assigned to this manuscript yet."];
            }

            $who = $assignee
                ? (trim("{$assignee->first_name} {$assignee->last_name}") ?: 'the assigned member') . " ({$assignee->email})"
                : "user #{$assignedId}";

            return ['visible' => false, 'reason' => "Wrong account: you are signed in as {$user->email}, but this manuscript's {$roleLabel} is {$who}. Sign in with that account to submit this stage."];
        }

        $keys = array_keys(self::STAGES);
        $currentKey = $manuscript->production_stage ?? 'twg_role_assignment';
        $currentIndex = array_search($currentKey, $keys, true);
        $currentIndex = $currentIndex === false ? 0 : $currentIndex;
        $targetIndex = array_search($stageKey, $keys, true);

        if ($currentIndex < $targetIndex) {
            $currentLabel = self::STAGES[$currentKey] ?? $currentKey;

            return ['visible' => false, 'reason' => "Earlier stage unfinished: this manuscript is still at {$currentLabel} and has not reached " . self::STAGES[$stageKey] . ' yet.'];
        }

        if ($currentIndex > $targetIndex) {
            return ['visible' => false, 'reason' => 'Already submitted: this stage is complete and the manuscript has moved on to ' . (self::STAGES[$currentKey] ?? $currentKey) . '.'];
        }

        if ($substage !== $awaiting) {
            $label = $labels[$substage] ?? $substage;

            return ['visible' => false, 'reason' => "Already submitted: this stage is currently \"{$label}\", so it has already been passed on."];
        }

        return ['visible' => true, 'reason' => null];
    }

    /**
     * TWG Coordinator Dashboard
     */
    public function index(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$user->hasRole('twg_coordinator') && $user->hasRole('twg_member')) {
            return $this->taskQueue($request);
        }

        $baseQuery = Manuscript::whereHas('journal', function ($q) use ($user) {
                $q->where('twg_coordinator_id', $user->id);
            })
            ->whereIn('stage', ['production', 'publication', 'published']);

        $totalCount = (clone $baseQuery)->count();

        $completedCount = (clone $baseQuery)
            ->where(function ($q) {
                $q->where('production_stage', 'ready_for_publication')
                  ->orWhereIn('stage', ['publication', 'published']);
            })
            ->count();

        $inProgressCount = $totalCount - $completedCount;

        $openIssuesCount = \App\Models\ManuscriptIssue::whereIn(
                'manuscript_id',
                (clone $baseQuery)->pluck('id')
            )
            ->where('status', '!=', 'resolved')
            ->count();

        $journalFilter = $request->input('journal_search');

        $journalsQuery = \App\Models\Journal::where('twg_coordinator_id', $user->id)
            ->withCount([
                'manuscripts as total_manuscripts_count' => function ($q) {
                    $q->whereIn('stage', ['production', 'publication', 'published']);
                },
                'manuscripts as completed_count' => function ($q) {
                    $q->where(function ($sq) {
                        $sq->where('production_stage', 'ready_for_publication')
                           ->orWhereIn('stage', ['publication', 'published']);
                    });
                },
            ]);

        if ($journalFilter) {
            $journalsQuery->where('title', 'like', "%{$journalFilter}%");
        }

        $twgJournals = $journalsQuery->orderBy('title')->get();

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
     * List the TWG Coordinator's manuscripts, scoped to a single journal (INCLUDING PUBLISHED).
     */
    public function journalManuscripts(Request $request, \App\Models\Journal $journal)
    {
        /** @var User $user */
        $user = Auth::user();

        abort_unless((int) $journal->twg_coordinator_id === (int) $user->id, 403, 'Only the TWG Coordinator for this journal can view its manuscripts.');

        $baseQuery = Manuscript::where('journal_id', $journal->id)
            ->whereIn('stage', ['production', 'publication', 'published']);

        $query = (clone $baseQuery)
            ->with([
                'journal',
                'user',
                'assignedCopyeditor',
                'assignedTypesetter',
                'assignedProofreader',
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
            $query->where('production_stage', $request->input('production_stage'));
        }

        if ($request->filled('stage')) {
            $query->where('stage', $request->input('stage'));
        }

        $list = $query->get();

        $totalCount = (clone $baseQuery)->count();

        $completedCount = (clone $baseQuery)
            ->where(function ($q) {
                $q->where('production_stage', 'ready_for_publication')
                  ->orWhereIn('stage', ['publication', 'published']);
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
     * TWG Member Task Queue — including Copyeditor, Typesetter, and Proofreader assignments.
     */
    public function taskQueue(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $baseQuery = Manuscript::whereIn('stage', ['production', 'publication', 'published'])
            ->where(function ($q) use ($user) {
                $q->where('assigned_copyeditor_id', $user->id)
                    ->orWhere('assigned_typesetter_id', $user->id)
                    ->orWhere('assigned_proofreader_id', $user->id);
            });

        $totalCount = (clone $baseQuery)->count();

        $completedCount = (clone $baseQuery)
            ->where(function ($q) {
                $q->where('production_stage', 'ready_for_publication')
                  ->orWhereIn('stage', ['publication', 'published']);
            })
            ->count();

        $inProgressCount = $totalCount - $completedCount;

        $journalFilter = $request->input('journal_search');

        $journalsQuery = \App\Models\Journal::whereIn(
                'id',
                (clone $baseQuery)->pluck('journal_id')->unique()
            )
            ->withCount([
                'manuscripts as total_manuscripts_count' => function ($q) use ($user) {
                    $q->whereIn('stage', ['production', 'publication', 'published'])
                      ->where(function ($q) use ($user) {
                          $q->where('assigned_copyeditor_id', $user->id)
                              ->orWhere('assigned_typesetter_id', $user->id)
                              ->orWhere('assigned_proofreader_id', $user->id);
                      });
                },
                'manuscripts as completed_count' => function ($q) use ($user) {
                    $q->where(function ($sq) {
                        $sq->where('production_stage', 'ready_for_publication')
                           ->orWhereIn('stage', ['publication', 'published']);
                    })
                    ->where(function ($q) use ($user) {
                        $q->where('assigned_copyeditor_id', $user->id)
                            ->orWhere('assigned_typesetter_id', $user->id)
                            ->orWhere('assigned_proofreader_id', $user->id);
                    });
                },
            ]);

        if ($journalFilter) {
            $journalsQuery->where('title', 'like', "%{$journalFilter}%");
        }

        $memberJournals = $journalsQuery->orderBy('title')->get();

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
     * This member's assigned manuscripts, scoped to a single journal (INCLUDING PUBLISHED).
     */
    public function taskQueueJournal(Request $request, \App\Models\Journal $journal)
    {
        /** @var User $user */
        $user = Auth::user();

        $baseQuery = Manuscript::where('journal_id', $journal->id)
            ->whereIn('stage', ['production', 'publication', 'published'])
            ->where(function ($q) use ($user) {
                $q->where('assigned_copyeditor_id', $user->id)
                    ->orWhere('assigned_typesetter_id', $user->id)
                    ->orWhere('assigned_proofreader_id', $user->id);
            });

        // Tinanggal ang dating "where('stage', '!=', 'publication')" para lumitaw ang published manuscripts!
        $query = (clone $baseQuery)
            ->with([
                'journal',
                'user',
                'assignedCopyeditor',
                'assignedTypesetter',
                'assignedProofreader',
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
            $query->where('production_stage', $request->input('production_stage'));
        }

        if ($request->filled('stage')) {
            $query->where('stage', $request->input('stage'));
        }

        $list = $query->get();

        $totalCount = (clone $baseQuery)->count();

        $completedCount = (clone $baseQuery)
            ->where(function ($q) {
                $q->where('production_stage', 'ready_for_publication')
                  ->orWhereIn('stage', ['publication', 'published']);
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
            (int) $manuscript->journal->twg_coordinator_id === (int) $user->id;

        // Int-cast on both sides: ids can arrive as strings depending on the
        // driver / PDO settings, and a strict === would silently lock the
        // assigned member out of their own stage.
        $isAssignedProductionMember =
            in_array((int) $user->id, array_map('intval', array_filter([
                $manuscript->assigned_copyeditor_id,
                $manuscript->assigned_typesetter_id,
                $manuscript->assigned_proofreader_id,
            ], fn ($id) => $id !== null)), true);

        if (!$isCoordinatorForJournal && !$isAssignedProductionMember && !$user->hasRole('eic')) {
            abort(
                403,
                'Unauthorized access to this manuscript workflow.'
            );
        }
        
        // Landing page for assigned copyeditors / typesetters / proofreaders:
        // the default stage is "TWG Role Assignment", which is a coordinator
        // screen. Send them to the stage that belongs to their role, as long
        // as that stage is already unlocked by production_stage.
        // Anything that is not a TWG workflow stage (e.g. the manuscript's overall
        // stage 'production' from an old link) falls back to the current stage.
        if (!array_key_exists((string) $stage, self::STAGES)) {
            $stage = null;
        }

        $requestedStage = $stage ?? ($manuscript->production_stage ?? 'twg_role_assignment');

        if (!$isCoordinatorForJournal
            && !$user->hasRole('eic')
            && $isAssignedProductionMember
            && $requestedStage === 'twg_role_assignment'
        ) {
            [$ownStage, $ownStageUnlocked] = $this->memberStageFor($manuscript, $user);

            if ($ownStage && $ownStageUnlocked) {
                return redirect()->route('twg.manuscripts.stage', [$manuscript, $ownStage]);
            }
        }

        $manuscript->load([
            'journal',
            'user',
            'files',
            'feedbacks.user',
            'assignedCopyeditor',
            'assignedTypesetter',
            'assignedProofreader',
            'issues',
            'publicationIssue',
            'mlPredictions', 'stageSchedules'
        ]);

        $eicNote = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'twg_endorsement')
            ->where('recommendation', '!=', 'not_endorse')
            ->sortByDesc('created_at')
            ->first();

        $productionFiles = $manuscript->files->where('is_selected', true);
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

        $proofreadingNote = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'twg_role_assignment')
            ->where('recommendation', 'proofreading_instruction')
            ->sortByDesc('created_at')
            ->first();

        $isCoordinator = $isCoordinatorForJournal;
        $rolesAssigned = !is_null($manuscript->assigned_copyeditor_id);

        $copyeditingSubstage = $manuscript->copyediting_substage ?? 'awaiting_copyeditor';
        $copyeditingSubstageLabel = self::COPYEDITING_SUBSTAGES[$copyeditingSubstage] ?? 'Awaiting Copyeditor';

        $isAssignedCopyeditor = $isAssignedProductionMember &&
            $manuscript->assigned_copyeditor_id !== null &&
            (int) $user->id === (int) $manuscript->assigned_copyeditor_id;

        $isAssignedProofreader = $isAssignedProductionMember &&
            $manuscript->assigned_proofreader_id !== null &&
            (int) $user->id === (int) $manuscript->assigned_proofreader_id;

        $copyeditingHistory = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'copyediting_review')
            ->sortByDesc('created_at')
            ->values();

        $copyeditedFile = $manuscript->getLatestFile('copyedited');

        // The file passed to the Copyeditor: the latest endorsed (is_selected)
        // 'manuscript' / 'revision' file, falling back to the latest of either type.
        $sourceCandidates = $manuscript->files
            ->whereIn('file_type', ['manuscript', 'revision']);
        $copyeditingSourceFile = $sourceCandidates
            ->where('is_selected', true)
            ->sortByDesc(fn ($f) => [(int) $f->version, (int) $f->id])
            ->first()
            ?? $sourceCandidates
                ->sortByDesc(fn ($f) => [(int) $f->version, (int) $f->id])
                ->first();

        $copyeditorNote = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'copyediting_review')
            ->where('recommendation', 'start_review')
            ->sortByDesc('created_at')
            ->first();

        $copyeditorNoteHistory = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'copyediting_review')
            ->where('recommendation', 'start_review')
            ->sortByDesc('created_at')
            ->values();

        $authorFeedback = $manuscript->feedbacks
            ->where('role_type', 'author')
            ->where('stage', 'copyediting_review')
            ->sortByDesc('created_at')
            ->first();

        $authorFeedbackHistory = $manuscript->feedbacks
            ->where('role_type', 'author')
            ->where('stage', 'copyediting_review')
            ->sortByDesc('created_at')
            ->values();

        $copyeditingApprovalNote = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'copyediting_review')
            ->where('recommendation', 'approve')
            ->sortByDesc('created_at')
            ->first();

        $typesettingSubstage = $manuscript->typesetting_substage ?? 'awaiting_typesetter';
        $typesettingSubstageLabel = self::TYPESETTING_SUBSTAGES[$typesettingSubstage] ?? 'Awaiting Typesetter';

        $isAssignedTypesetter = $isAssignedProductionMember &&
            $manuscript->assigned_typesetter_id !== null &&
            (int) $user->id === (int) $manuscript->assigned_typesetter_id;

        $typesettingHistory = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'typesetting_review')
            ->sortByDesc('created_at')
            ->values();

        // Always the latest copyedited file, regardless of stage or whether a
        // typeset file already exists - this is the file passed to the Typesetter.
        $copyeditedFileForTypesetting = $copyeditedFile;

        $typesetFile = $manuscript->getLatestFile('typeset');

        $typesetterNote = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'typesetting_review')
            ->where('recommendation', 'start_review')
            ->sortByDesc('created_at')
            ->first();

        $typesetterNoteHistory = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'typesetting_review')
            ->where('recommendation', 'start_review')
            ->sortByDesc('created_at')
            ->values();

        $typesettingApprovalNote = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'typesetting_review')
            ->where('recommendation', 'approve')
            ->sortByDesc('created_at')
            ->first();

        $finalProofFile = $manuscript->getLatestFile('final_proof');
        $finalProofSubstage = $manuscript->final_proof_substage;
        $finalProofSubstageLabel = self::FINAL_PROOF_SUBSTAGES[$finalProofSubstage] ?? 'Not Yet Generated';

        $finalProofNote = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'final_proof_generation')
            ->where('recommendation', 'generated')
            ->sortByDesc('created_at')
            ->first();

        $authorProofFeedback = $manuscript->feedbacks
            ->where('role_type', 'author')
            ->where('stage', 'final_proof_generation')
            ->sortByDesc('created_at')
            ->first();

        $finalProofAuthorHistory = $manuscript->feedbacks
            ->where('role_type', 'author')
            ->where('stage', 'final_proof_generation')
            ->sortByDesc('created_at')
            ->values();

        $stage = $stage ?? ($manuscript->production_stage ?? 'twg_role_assignment');

        $viewName = 'twg.workflow.' . str_replace('_', '-', $stage);

        if (!view()->exists($viewName)) {
            $viewName = 'twg.workflow.twg-role-assignment';
            $stage = 'twg_role_assignment';
        }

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
                        ->orWhere('assigned_typesetter_id', $member->id)
                        ->orWhere('assigned_proofreader_id', $member->id);
                })
                ->count();

            return $member;
        });

        $copyeditingFormState = $this->passOnFormState($manuscript, $user, 'copyeditor');
        $typesettingFormState = $this->passOnFormState($manuscript, $user, 'typesetter');

        return view(
            $viewName,
            compact(
                'manuscript',
                'stage',
                'copyeditingFormState',
                'typesettingFormState',
                'copyeditingSourceFile',
                'twgMembers',
                'eicNote',
                'productionFiles',
                'copyeditingNote',
                'typesettingNote',
                'proofreadingNote',
                'isCoordinator',
                'rolesAssigned',
                'copyeditingSubstage',
                'copyeditingSubstageLabel',
                'isAssignedCopyeditor',
                'isAssignedProofreader',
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
     * Assign Copyeditor, Typesetter, and Proofreader.
     */
    public function assignRoles(
        Request $request,
        Manuscript $manuscript,
        \App\Services\MlPredictionService $mlService
    ) {
        if (
            !$manuscript->journal ||
            (int) $manuscript->journal->twg_coordinator_id !== (int) Auth::id()
        ) {
            abort(403, 'Only the assigned TWG Coordinator can assign roles.');
        }

        $eligibleIds = $manuscript->journal->twgMemberRoster()
            ->push($manuscript->journal->twgCoordinator)
            ->filter()
            ->pluck('id')
            ->unique()
            ->all();

        $request->validate([
            'assigned_copyeditor_id'  => ['required', 'exists:users,id', Rule::in($eligibleIds)],
            'assigned_typesetter_id'  => ['required', 'exists:users,id', Rule::in($eligibleIds)],
            'assigned_proofreader_id' => ['nullable', 'exists:users,id', Rule::in($eligibleIds)],
            'copyediting_note'        => 'nullable|string|max:2000',
            'typesetting_note'        => 'nullable|string|max:2000',
            'proofreading_note'       => 'nullable|string|max:2000',
        ], [
            'assigned_copyeditor_id.required' => 'Please select a copyeditor for this manuscript.',
            'assigned_copyeditor_id.in'  => 'Selected copyeditor is not on this journal\'s TWG roster.',
            'assigned_typesetter_id.required' => 'Please select a typesetter for this manuscript.',
            'assigned_typesetter_id.in'  => 'Selected typesetter is not on this journal\'s TWG roster.',
            'assigned_proofreader_id.in' => 'Selected proofreader is not on this journal\'s TWG roster.',
            'copyediting_note.max'        => 'Copyediting notes must not exceed 2000 characters.',
            'typesetting_note.max'        => 'Typesetting notes must not exceed 2000 characters.',
            'proofreading_note.max'       => 'Proofreading notes must not exceed 2000 characters.',
        ]);

        if (!is_null($manuscript->assigned_copyeditor_id)) {
            return redirect()
                ->route('twg.manuscripts.stage', [$manuscript, 'twg_role_assignment'])
                ->with('error', 'Roles have already been assigned for this manuscript and cannot be changed.');
        }

        $manuscript->update([
            'assigned_copyeditor_id'  => $request->assigned_copyeditor_id,
            'assigned_typesetter_id'  => $request->assigned_typesetter_id,
            'assigned_proofreader_id' => $request->assigned_proofreader_id,
            'production_stage'        => 'copyediting_review',
            'copyediting_substage'    => 'awaiting_copyeditor',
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
        
        $avgCopyeditingDuration = Manuscript::where('assigned_copyeditor_id', $request->assigned_copyeditor_id)
            ->whereNotNull('actual_production_days')
            ->avg('actual_production_days') ?? 0.0;

        $avgTypesetterDuration = Manuscript::where('assigned_typesetter_id', $request->assigned_typesetter_id)
            ->whereNotNull('actual_production_days')
            ->avg('actual_production_days') ?? 0.0;

        $productionPrediction = MlPrediction::firstOrCreate(
            [
                'manuscript_id' => $manuscript->id,
                'stage' => 'production',
            ],
            [
                'model_version' => 'rf4_early_v1',
                'input_features' => [
                    'subject_area' => $manuscript->subjectArea->name ?? null,
                    'page_count' => $manuscript->page_count,
                ],
            ]
        );

        $mlService->predictProductionRecalc($productionPrediction, [
            'subject_area' => $manuscript->subjectArea->name ?? $manuscript->subject_area,
            'page_count' => $manuscript->page_count,
            'twg_copyeditor_workload' => $ceWorkload,
            'twg_typesetter_workload' => $tsWorkload,
            'avg_copyediting_duration' => round((float)$avgCopyeditingDuration, 2),
            'avg_typesetter_duration' => round((float)$avgTypesetterDuration, 2),
        ]);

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

        if ($request->filled('proofreading_note')) {
            $manuscript->feedbacks()->create([
                'user_id'        => Auth::id(),
                'role_type'      => 'twg',
                'stage'          => 'twg_role_assignment',
                'remarks'        => $request->proofreading_note,
                'recommendation' => 'proofreading_instruction',
            ]);
        }

        // Notify Copyeditor
        $copyeditor = User::find($request->assigned_copyeditor_id);
        if ($copyeditor) {
            $message = "You've been assigned as Copyeditor to manuscript {$manuscript->reference_no} ({$manuscript->title}).";
            if ($request->filled('copyediting_note')) {
                $message .= " TWG Coordinator instruction: {$request->copyediting_note}";
            }
            $copyeditor->notify(
                new ManuscriptNotification(
                    $message,
                    route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
                )
            );
        }

        // Notify Typesetter
        $typesetter = User::find($request->assigned_typesetter_id);
        if ($typesetter) {
            $message = "You've been assigned as Typesetter to manuscript {$manuscript->reference_no} ({$manuscript->title}).";
            if ($request->filled('typesetting_note')) {
                $message .= " TWG Coordinator instruction: {$request->typesetting_note}";
            }
            $typesetter->notify(
                new ManuscriptNotification(
                    $message,
                    route('twg.manuscripts.stage', [$manuscript, 'typesetting_layout_review'])
                )
            );
        }

        // Notify Proofreader
        if ($request->filled('assigned_proofreader_id')) {
            $proofreader = User::find($request->assigned_proofreader_id);
            if ($proofreader) {
                $message = "You've been assigned as Proofreader to manuscript {$manuscript->reference_no} ({$manuscript->title}).";
                if ($request->filled('proofreading_note')) {
                    $message .= " TWG Coordinator instruction: {$request->proofreading_note}";
                }
                $proofreader->notify(
                    new ManuscriptNotification(
                        $message,
                        route('twg.manuscripts.stage', [$manuscript, 'final_proof_generation'])
                    )
                );
            }
        }

        return redirect()
            ->route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
            ->with('success', 'TWG roles assigned. Moved to Copyediting Review.');
    }

    /**
     * Advance the manuscript through the Copyediting Review sub-stage.
     */
    public function submitCopyeditingReview(
        Request $request,
        Manuscript $manuscript
    ) {
        /** @var User $user */
        $user = Auth::user();

        $isCoordinator = $manuscript->journal &&
            (int) $manuscript->journal->twg_coordinator_id === (int) $user->id;

        $isAssignedCopyeditor = $manuscript->assigned_copyeditor_id !== null
            && (int) $user->id === (int) $manuscript->assigned_copyeditor_id;
        $currentSubstage = $manuscript->copyediting_substage ?? 'awaiting_copyeditor';

        $authorFeedback = $manuscript->feedbacks
            ->where('role_type', 'author')
            ->where('stage', 'copyediting_review')
            ->sortByDesc('created_at')
            ->first();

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
            'copyedited_file' => $request->action === 'start_review'
                ? 'required|file|mimes:pdf,doc,docx|max:20480'
                : 'nullable|file|mimes:pdf,doc,docx|max:20480',
        ], [
            'remarks.required' => 'The Author asked for revisions on this manuscript — please explain why you\'re approving it anyway before it moves to Typesetting.',
            'copyedited_file.required' => 'Please attach the copyedited file before marking this manuscript as ready — the Author won\'t be able to review it otherwise.',
        ]);

        $transitions = [
            'start_review'      => ['awaiting_copyeditor', 'in_review', 'copyeditor'],
            'forward_to_author' => ['in_review,author_responded', 'pending_author', 'coordinator'],
            'return_to_twg'     => ['in_review,author_responded', 'returned_to_twg', 'coordinator'],
            'approve'           => ['author_responded,in_review', 'approved', 'coordinator'],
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
            abort(403, 'Only the assigned Copyeditor can upload the copyedited file and mark it ready.');
        }

        if ($actor === 'coordinator' && !$isCoordinator) {
            abort(403, 'Only the TWG Coordinator can perform this action.');
        }

        if ($action === 'forward_to_author'
            && !$request->hasFile('copyedited_file')
            && !$manuscript->getLatestFile('copyedited')) {
            return redirect()
                ->route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
                ->with('error', 'No copyedited file has been attached to this manuscript yet. Ask the assigned Copyeditor to upload one before forwarding it to the Author.');
        }

        // Only the assigned Copyeditor may upload a copyedited file. A Coordinator
        // who is not the assignee cannot attach one (e.g. through the Forward to
        // Author modal).
        if ($request->hasFile('copyedited_file') && !$isAssignedCopyeditor) {
            return redirect()
                ->route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
                ->with('error', 'Only the assigned Copyeditor can upload a copyedited file.');
        }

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
                        route('twg.manuscripts.stage', [$manuscript, 'typesetting_layout_review'])
                    )
                );
            }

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

        if ($action === 'start_review' && $manuscript->journal?->twgCoordinator) {
            $manuscript->journal->twgCoordinator->notify(
                new ManuscriptNotification(
                    "Manuscript {$manuscript->reference_no} is ready for your copyediting review.",
                    route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
                )
            );
        }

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
     * Pull a manuscript back from Typesetting into Copyediting.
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
            'production_stage'     => 'copyediting_review',
            'copyediting_substage' => 'awaiting_copyeditor',
            'typesetting_substage' => null,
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
     * Pull a manuscript back from Final Proof into Typesetting.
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
            'production_stage'     => 'typesetting_layout_review',
            'typesetting_substage' => 'awaiting_typesetter',
            'final_proof_substage' => null,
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
            (int) $manuscript->journal->twg_coordinator_id === (int) $user->id;

        $isAssignedTypesetter = $manuscript->assigned_typesetter_id !== null
            && (int) $user->id === (int) $manuscript->assigned_typesetter_id;
        $currentSubstage = $manuscript->typesetting_substage ?? 'awaiting_typesetter';

        $transitions = [
            'start_review'  => ['awaiting_typesetter', 'in_review', 'typesetter'],
            'return_to_twg' => ['in_review', 'returned_to_twg', 'coordinator'],
            'approve'       => ['in_review', 'approved', 'coordinator'],
        ];

        $request->validate([
            'action'        => 'required|in:start_review,return_to_twg,approve',
            'remarks'       => 'nullable|string|max:2000',
            'typeset_file'  => $request->action === 'start_review'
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
            abort(403, 'Only the assigned Typesetter can upload the typeset file and mark it ready.');
        }

        if ($actor === 'coordinator' && !$isCoordinator) {
            abort(403, 'Only the TWG Coordinator can perform this action.');
        }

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
            'start_review' => 'Manuscript marked ready and forwarded to the TWG Coordinator for review.',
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
            'proof_file' => 'required|file|mimes:pdf|max:20480',
            'remarks'    => 'nullable|string|max:2000',
        ]);

        $this->storeVersionedFile(
            $manuscript,
            $request->file('proof_file'),
            'final_proof',
            'manuscripts/proofs',
            ['is_selected' => true]
        );

        $this->logFeedback($manuscript, 'final_proof_generation', $request->remarks, 'generated');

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