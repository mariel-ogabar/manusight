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
     * TWG Coordinator Dashboard
     */
    public function index(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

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

        // Filter by production stage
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

        if (!$isCoordinatorForJournal && !$user->hasRole('eic')) {
            abort(
                403,
                'Unauthorized access to this manuscript workflow.'
            );
        }
        
        $manuscript->load([
            'journal',
            'user',
            'files',
            'feedbacks',
            'assignedCopyeditor',
            'assignedTypesetter',
            'issues',
        ]);

        $stage = $stage ?? 'twg_role_assignment';

        $viewName = 'twg.workflow.' .
            str_replace('_', '-', $stage);

        // Fallback to role assignment page if the requested
        // workflow view does not exist.
        if (!view()->exists($viewName)) {
            $viewName = 'twg.workflow.twg-role-assignment';
            $stage = 'twg_role_assignment';
        }

        // TWG members available for Copyeditor/Typesetter assignment,
        // annotated with their current active production workload so the
        // Coordinator can see who's already stretched thin before assigning.
        $twgMembers = User::whereHas('roles', function ($q) {
            $q->whereIn('name', ['twg_coordinator', 'twg_member']);
        })->get()->map(function (User $member) {
            $member->active_workload = Manuscript::where(function ($q) {
                    // NULL production_stage means production hasn't been
                    // marked as finished — treat it as still active rather
                    // than silently dropping it (production_stage != '...'
                    // excludes NULL rows in SQL and undercounts).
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
                'twgMembers'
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
        ]);

        $manuscript->update([
            'assigned_copyeditor_id' => $request->assigned_copyeditor_id,
            'assigned_typesetter_id' => $request->assigned_typesetter_id,
            'production_stage'       => 'copyediting_review',
        ]);

        /*
         * Notify Copyeditor
         */
        $copyeditor = User::find(
            $request->assigned_copyeditor_id
        );

        if ($copyeditor) {
            $copyeditor->notify(
                new ManuscriptNotification(
                    "You've been assigned as Copyeditor to manuscript {$manuscript->reference_no} ({$manuscript->title}).",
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
            $typesetter->notify(
                new ManuscriptNotification(
                    "You've been assigned as Typesetter to manuscript {$manuscript->reference_no} ({$manuscript->title}).",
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
     * Submit Copyediting Review.
     */
    public function submitCopyeditingReview(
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
                    'typesetting_layout_review',
            ]);

            /*
             * Notify Typesetter
             */
            if ($manuscript->assignedTypesetter) {
                $manuscript->assignedTypesetter->notify(
                    new ManuscriptNotification(
                        "Manuscript {$manuscript->reference_no} has passed copyediting review and is ready for typesetting and layout review.",
                        route(
                            'twg.manuscripts.stage',
                            [
                                $manuscript,
                                'typesetting_layout_review'
                            ]
                        )
                    )
                );
            }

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
                'Copyediting review saved.'
            );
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