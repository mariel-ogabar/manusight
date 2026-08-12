<?php

namespace App\Http\Controllers\Twg;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Manuscript;
use App\Models\User;

class TwgController extends Controller
{
    // Defines the 7-step production pipeline in order.
    // Keeping this as one source of truth avoids the stage list
    // drifting out of sync between the controller and the view.
    public const STAGES = [
        'production_endorsement'    => 'Stage 1: Production Endorsement',
        'copyediting'                => 'Stage 2: Copyediting',
        'cover_design'               => 'Stage 3: Cover Design',
        'typesetting_layout'         => 'Stage 4: Typesetting & Layout',
        'publication_proof'          => 'Stage 5: Publication Proof Generation',
        'final_production_revision'  => 'Stage 6: Final Production Revision',
        'publication'                => 'Stage 7: Publication',
    ];

    public function index(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        // TWG Coordinator is assigned per JOURNAL (journals.twg_coordinator_id),
        // not per manuscript. A manuscript belongs to this TWG Coordinator's
        // queue if its journal is assigned to them AND it has actually reached
        // the production stage — earlier-stage manuscripts under the same
        // journal (submission, peer_review, etc.) are not yet TWG's concern.
        $baseQuery = Manuscript::whereHas('journal', function ($q) use ($user) {
            $q->where('twg_coordinator_id', $user->id);
        })->where('stage', 'production');

        $query = (clone $baseQuery)->with(['journal', 'user'])->latest();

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

        $totalCount    = (clone $baseQuery)->count();
        $completedCount = (clone $baseQuery)->where('production_stage', 'publication')->count();
        $inProgressCount = $totalCount - $completedCount;
        $activeStagesCount = (clone $baseQuery)
            ->whereNotNull('production_stage')
            ->distinct('production_stage')
            ->count('production_stage');

        return view('twg.dashboard', compact(
            'list',
            'totalCount',
            'inProgressCount',
            'completedCount',
            'activeStagesCount'
        ));
    }
}