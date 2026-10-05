<?php

namespace App\Http\Controllers;

use App\Services\Monitoring\NeedsAttentionQuery;
use App\Services\Monitoring\StageStatusEvaluator;
use App\Services\Monitoring\StageStatusPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

/**
 * Drill-down for the dashboard "Needs Attention" counts: /needs-attention?category=overdue.
 * Everything is scoped to the signed-in user by NeedsAttentionQuery.
 */
class NeedsAttentionController extends Controller
{
    public function index(Request $request, NeedsAttentionQuery $query, StageStatusEvaluator $evaluator, StageStatusPresenter $presenter): View|JsonResponse
    {
        $user     = Auth::user();
        $category = $request->query('category');

        abort_if($category !== null && ! NeedsAttentionQuery::isCategory($category), 404);

        $counts = $query->counts($user);
        $items  = $query->items($user, $category);

        // Why each stage is on the list (blocked reason, what is late or at risk, who must act).
        // Same evaluator + presenter as the Timeline Estimation modal; read-only.
        $reasons     = [];
        $evaluations = [];
        foreach ($items as $row) {
            try {
                $manuscript = $row->manuscript;
                if (! $manuscript) {
                    continue;
                }

                $evaluations[$manuscript->id] ??= $evaluator->evaluateAll($manuscript->loadMissing('stageSchedules'));
                $facts = $presenter->present($row, $evaluations[$manuscript->id][$row->stage] ?? null);

                $reasons[$row->id] = [
                    'lines'     => $facts['blocked_reason'] ? [$facts['blocked_reason']] : $facts['reasons'],
                    'countdown' => $facts['countdown'],
                    'tone'      => $facts['countdown_tone'],
                    'role'      => $facts['responsible_role'] ? ucwords(str_replace('_', ' ', $facts['responsible_role'])) : null,
                ];
            } catch (Throwable $e) {
                report($e); // a monitoring problem must never break the list
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'counts' => $counts,
                'items'  => $items->map(fn ($row) => [
                    'manuscript_id' => $row->manuscript_id,
                    'reference_no'  => $row->manuscript?->reference_no,
                    'title'         => $row->manuscript?->title,
                    'stage'         => $row->stage,
                    'status'        => $row->status,
                    'reason'        => implode('; ', $reasons[$row->id]['lines'] ?? []) ?: null,
                    'due'           => $row->scheduled_end_date?->toDateString(),
                ])->values(),
            ]);
        }

        return view('needs-attention.index', compact('counts', 'items', 'category', 'reasons'));
    }
}
