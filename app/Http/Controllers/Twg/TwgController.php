<?php

namespace App\Http\Controllers\Twg;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Manuscript;
use App\Models\User;
use App\Notifications\ManuscriptNotification;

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
        // and have reached the production stage.
        $baseQuery = Manuscript::whereHas('journal', function ($q) use ($user) {
                $q->where('twg_coordinator_id', $user->id);
            })
            ->where('stage', 'production');

        $query = (clone $baseQuery)
            ->with([
                'journal',
                'user',
                'assignedCopyeditor',
                'assignedTypesetter',
            ])
            ->latest();

        // Search
        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('reference_no', 'like', "%{$search}%");
            });
        }

        if ($request->filled('production_stage')) {
            $query->where(
                'production_stage',
                $request->input('production_stage')
            );
        }

        $list = $query->get();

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

        return view('twg.dashboard', compact(
            'list',
            'totalCount',
            'inProgressCount',
            'completedCount',
            'openIssuesCount'
        ));
    }

        /**
     * TWG Member Task Queue — manuscripts assigned to the
     * logged-in copyeditor or typesetter.
     */
    public function taskQueue(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $baseQuery = Manuscript::where('stage', 'production')
            ->where(function ($q) use ($user) {
                $q->where('assigned_copyeditor_id', $user->id)
                    ->orWhere('assigned_typesetter_id', $user->id);
            });

        $query = (clone $baseQuery)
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
            $query->where(
                'production_stage',
                $request->input('production_stage')
            );
        }

        $list = $query->get();

        $totalCount = (clone $baseQuery)->count();

        $completedCount = (clone $baseQuery)
            ->where('production_stage', 'ready_for_publication')
            ->count();

        $inProgressCount = $totalCount - $completedCount;

        return view('twg.taskqueue', compact(
            'list',
            'totalCount',
            'inProgressCount',
            'completedCount'
        ));
    }


    /**
     * TWG Manuscripts Index List
     */
    public function manuscriptsIndex(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $query = Manuscript::whereHas('journal', function ($q) use ($user) {
                $q->where('twg_coordinator_id', $user->id);
            })
            ->where('stage', 'production')
            ->with(['user', 'assignedCopyeditor', 'assignedTypesetter'])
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

        $list = $query->get();

        return view('twg.manuscripts.index', compact('list'));
    }


    /**
     * TWG Print & Distribution View
     */
    public function printDistribution(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $manuscripts = Manuscript::whereHas('journal', function ($q) use ($user) {
                $q->where('twg_coordinator_id', $user->id);
            })
            ->where('stage', 'production')
            ->with(['journal', 'user', 'assignedCopyeditor', 'assignedTypesetter'])
            ->latest()
            ->get();

        return view('twg.print-distribution', compact('manuscripts'));
    }


    /**
     * Copyeditor Dashboard View
     */
    public function copyeditorDashboard(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $assignedManuscripts = Manuscript::where('assigned_copyeditor_id', $user->id)
            ->with(['journal', 'user'])
            ->latest()
            ->get();

        $assignedCount = $assignedManuscripts->count();
        $inProgressCount = $assignedManuscripts->where('production_stage', 'copyediting_review')->count();
        $submittedCount = $assignedManuscripts->where('production_stage', '!=', 'copyediting_review')->count();
        $pendingStartCount = $assignedManuscripts->whereNull('production_stage')->count();

        return view('twg.copyeditor-dashboard', compact(
            'assignedManuscripts',
            'assignedCount',
            'inProgressCount',
            'submittedCount',
            'pendingStartCount'
        ));
    }


    /**
     * Layout Artist Dashboard View
     */
    public function layoutArtistDashboard(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $assignedManuscripts = Manuscript::where('assigned_typesetter_id', $user->id)
            ->with(['journal', 'user'])
            ->latest()
            ->get();

        $assignedCount = $assignedManuscripts->count();
        $inProgressCount = $assignedManuscripts->where('production_stage', 'typesetting_layout_review')->count();
        $submittedCount = $assignedManuscripts->where('production_stage', '!=', 'typesetting_layout_review')
            ->where('production_stage', '!=', null)
            ->count();
        $pendingStartCount = $assignedManuscripts->whereNull('production_stage')->count();

        return view('twg.layout-artist-dashboard', compact(
            'assignedManuscripts',
            'assignedCount',
            'inProgressCount',
            'submittedCount',
            'pendingStartCount'
        ));
    }


    /**
     * Handle Sidebar Role Switching
     */
    public function switchRole($role)
    {
        /** @var User $user */
        $user = Auth::user();

        switch ($role) {
            case 'coordinator':
                return redirect()->route('twg.dashboard');

            case 'copyeditor':
                return redirect()->route('twg.copyeditor.dashboard');

            case 'layout-artist':
                return redirect()->route('twg.layout-artist.dashboard');

            case 'production':
                $assignedManuscripts = Manuscript::whereHas('journal', function ($q) use ($user) {
                        $q->where('twg_coordinator_id', $user->id);
                    })->where('stage', 'production')->with(['journal', 'user'])->latest()->get();
                return view('twg.production-dashboard', compact('assignedManuscripts'));

            case 'print':
                $assignedManuscripts = Manuscript::where('production_stage', 'final_proof_generation')
                    ->with(['journal', 'user'])
                    ->latest()
                    ->get();
                return view('twg.print-dashboard', compact('assignedManuscripts'));

            case 'distribution':
                $assignedManuscripts = Manuscript::where('production_stage', 'ready_for_publication')
                    ->with(['journal', 'user'])
                    ->latest()
                    ->get();
                return view('twg.distribution-dashboard', compact('assignedManuscripts'));

            default:
                return redirect()->route('twg.dashboard');
        }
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
        ]);

        $eicNote = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('stage', 'twg_endorsement')
            ->where('recommendation', '!=', 'not_endorse')
            ->sortByDesc('created_at')
            ->first();

        $productionFiles = $manuscript->files->where('is_selected', true);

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

        $stage = $stage ?? 'twg_role_assignment';

        $viewName = 'twg.workflow.' .
            str_replace('_', '-', $stage);

        if (!view()->exists($viewName)) {
            $viewName = 'twg.workflow.twg-role-assignment';
            $stage = 'twg_role_assignment';
        }

        $twgMembers = User::whereHas('roles', function ($q) {
            $q->whereIn('name', ['twg_coordinator', 'twg_member']);
        })->get()->map(function (User $member) {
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
                'copyeditingHistory'
            )
        );
    }

    /**
     * Assign Copyeditor and Typesetter.
     */
    public function assignRoles(
        Request $request,
        Manuscript $manuscript
    ) {
        $request->validate([
            'assigned_copyeditor_id' => 'required|exists:users,id',
            'assigned_typesetter_id' => 'required|exists:users,id',
            'copyediting_note'      => 'nullable|string|max:2000',
            'typesetting_note'      => 'nullable|string|max:2000',
        ]);

        if (
            !$manuscript->journal ||
            $manuscript->journal->twg_coordinator_id !== Auth::id()
        ) {
            abort(403, 'Only the assigned TWG Coordinator can assign roles.');
        }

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
     * returned_to_twg loops back to awaiting_copyeditor once the
     * TWG Coordinator reassigns the manuscript.
     */
    public function submitCopyeditingReview(
        Request $request,
        Manuscript $manuscript
    ) {
        /** @var User $user */
        $user = Auth::user();

        $request->validate([
            'action'  => 'required|in:start_review,send_to_author,mark_author_responded,return_to_twg,reassign_to_copyeditor,approve',
            'remarks' => 'nullable|string|max:2000',
        ]);

        $isCoordinator = $manuscript->journal &&
            $manuscript->journal->twg_coordinator_id === $user->id;

        $isAssignedCopyeditor = $user->id === $manuscript->assigned_copyeditor_id;

        $currentSubstage = $manuscript->copyediting_substage ?? 'awaiting_copyeditor';

        // action => [required current substage(s), next substage, who can act]
        $transitions = [
            'start_review'           => ['awaiting_copyeditor', 'in_review', 'copyeditor'],
            'send_to_author'         => ['in_review', 'pending_author', 'copyeditor'],
            'mark_author_responded'  => ['pending_author', 'author_responded', 'copyeditor'],
            'return_to_twg'          => ['in_review,author_responded', 'returned_to_twg', 'copyeditor'],
            'reassign_to_copyeditor' => ['returned_to_twg', 'awaiting_copyeditor', 'coordinator'],
            'approve'                => ['in_review,author_responded', 'approved', 'copyeditor'],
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

        $manuscript->feedbacks()->create([
            'user_id'        => Auth::id(),
            'role_type'      => 'twg',
            'stage'          => 'copyediting_review',
            'remarks'        => $request->remarks,
            'recommendation' => $action,
        ]);

        $manuscript->update([
            'copyediting_substage' => $nextSubstage,
        ]);

        // "approved" is a transient status — immediately finalize
        // the sub-stage and advance the manuscript to Typesetting.
        if ($nextSubstage === 'approved') {

            $manuscript->update([
                'copyediting_substage' => 'completed',
                'production_stage'     => 'typesetting_layout_review',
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

            return redirect()
                ->route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
                ->with('success', 'Copyediting approved. Manuscript moved to Typesetting & Layout Review.');
        }

        // Notify whichever party needs to act next.
        if ($nextSubstage === 'returned_to_twg' && $manuscript->journal?->twgCoordinator) {
            $manuscript->journal->twgCoordinator->notify(
                new ManuscriptNotification(
                    "Manuscript {$manuscript->reference_no} was returned by the Copyeditor and needs your attention.",
                    route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
                )
            );
        }

        if ($nextSubstage === 'awaiting_copyeditor' && $manuscript->assignedCopyeditor) {
            $manuscript->assignedCopyeditor->notify(
                new ManuscriptNotification(
                    "Manuscript {$manuscript->reference_no} has been reassigned to you for copyediting.",
                    route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
                )
            );
        }

        return redirect()
            ->route('twg.manuscripts.stage', [$manuscript, 'copyediting_review'])
            ->with('success', 'Copyediting status updated: ' . self::COPYEDITING_SUBSTAGES[$nextSubstage] . '.');
    }


    /**
     * Submit Typesetting & Layout Review.
     */
    public function submitTypesettingReview(
        Request $request,
        Manuscript $manuscript
    ) {
        $request->validate([
            'recommendation' => 'required|in:approve,revision',
            'remarks'        => 'nullable|string',
        ]);

        $manuscript->feedbacks()->create([
            'user_id'        => Auth::id(),
            'role_type'      => 'twg',
            'remarks'        => $request->remarks,
            'recommendation' => $request->recommendation,
        ]);

        if ($request->recommendation === 'approve') {

            $manuscript->update([
                'production_stage' =>
                    'final_proof_generation',
            ]);

            /*
             * Notify TWG Coordinator / responsible user
             * that the manuscript is ready for final proof.
             */
        }

        return redirect()
            ->route(
                'twg.manuscripts.stage',
                [
                    $manuscript,
                    $manuscript->production_stage
                ]
            )
            ->with(
                'success',
                'Typesetting & layout review saved.'
            );
    }


    /**
     * Upload / Generate Final Proof.
     */
    public function generateFinalProof(
        Request $request,
        Manuscript $manuscript
    ) {
        $request->validate([
            'proof_file' =>
                'required|file|mimes:pdf|max:20480',
        ]);

        $path = $request->file('proof_file')
            ->store(
                'manuscripts/proofs',
                'public'
            );

        $manuscript->files()->create([
            'file_type' => 'final_proof',
            'file_path' => $path,
            'version'   => 1,
        ]);

        $manuscript->update([
            'production_stage' =>
                'ready_for_publication',
        ]);

        return redirect()
            ->route(
                'twg.manuscripts.stage',
                [
                    $manuscript,
                    'ready_for_publication'
                ]
            )
            ->with(
                'success',
                'Final proof generated. Manuscript is ready for publication.'
            );
    }
}