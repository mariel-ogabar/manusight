<?php

namespace App\Http\Controllers;

use App\Services\Monitoring\NeedsAttentionQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Drill-down for the dashboard "Needs Attention" counts: /needs-attention?category=overdue.
 * Everything is scoped to the signed-in user by NeedsAttentionQuery.
 */
class NeedsAttentionController extends Controller
{
    public function index(Request $request, NeedsAttentionQuery $query): View|JsonResponse
    {
        $user     = Auth::user();
        $category = $request->query('category');

        abort_if($category !== null && ! NeedsAttentionQuery::isCategory($category), 404);

        $counts = $query->counts($user);
        $items  = $query->items($user, $category);

        if ($request->expectsJson()) {
            return response()->json([
                'counts' => $counts,
                'items'  => $items->map(fn ($row) => [
                    'manuscript_id' => $row->manuscript_id,
                    'reference_no'  => $row->manuscript?->reference_no,
                    'title'         => $row->manuscript?->title,
                    'stage'         => $row->stage,
                    'status'        => $row->status,
                    'due'           => $row->scheduled_end_date?->toDateString(),
                ])->values(),
            ]);
        }

        return view('needs-attention.index', compact('counts', 'items', 'category'));
    }
}
