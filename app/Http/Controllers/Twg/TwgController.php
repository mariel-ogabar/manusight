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

        $query = $user->twgAssignedManuscripts()->with(['journal', 'user'])->latest();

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

        $allAssigned = $user->twgAssignedManuscripts();

        $totalCount    = $allAssigned->count();
        $completedCount = (clone $allAssigned)->where('production_stage', 'publication')->count();
        $inProgressCount = $totalCount - $completedCount;
        $activeStagesCount = (clone $allAssigned)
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