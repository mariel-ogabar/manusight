<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Manuscript;
use App\Models\User;
use App\Models\ManuscriptFile;

class SystemStatisticsController extends Controller
{
    public function index()
    {
        // 1. Manuscripts by Status metrics
        $manuscriptsPending = Manuscript::where('status', 'pending')->count();
        $manuscriptsReview = Manuscript::where('status', 'review')->count();
        $manuscriptsCopyediting = Manuscript::where('status', 'copyediting')->count();
        $manuscriptsProduction = Manuscript::where('status', 'production')->count();

        // 2. User Distribution metrics (Safe querying gamit ang relationship para hindi mag-error kung wala pang role sa DB)
        $authorCount = User::whereHas('roles', fn($q) => $q->where('name', 'author'))->count();
        $editorCount = User::whereHas('roles', fn($q) => $q->where('name', 'editor'))->count();
        $reviewerCount = User::whereHas('roles', fn($q) => $q->where('name', 'reviewer'))->count();
        $layoutArtistCount = User::whereHas('roles', fn($q) => $q->where('name', 'layout_artist'))->count();
        $adminCount = User::whereHas('roles', fn($q) => $q->where('name', 'eic'))->count();

        // 3. Design File Progress metrics
        $designPending = ManuscriptFile::where('status', 'pending')->count();
        $designInProgress = ManuscriptFile::where('status', 'in_progress')->count();
        $designSubmitted = ManuscriptFile::where('status', 'submitted')->count();
        $designApproved = ManuscriptFile::where('status', 'approved')->count();

        return view('eic.statistics', compact(
            'manuscriptsPending', 'manuscriptsReview', 'manuscriptsCopyediting', 'manuscriptsProduction',
            'authorCount', 'editorCount', 'reviewerCount', 'layoutArtistCount', 'adminCount',
            'designPending', 'designInProgress', 'designSubmitted', 'designApproved'
        ));
    }
}