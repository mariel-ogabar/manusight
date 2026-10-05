<?php

namespace App\Http\Controllers;

use App\Models\Manuscript;
use App\Models\User;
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
        $links       = [];
        $evaluations = [];
        foreach ($items as $row) {
            try {
                $manuscript = $row->manuscript;
                if (! $manuscript) {
                    continue;
                }

                $links[$manuscript->id] ??= $this->manuscriptUrl($user, $manuscript);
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
                    'url'           => $links[$row->manuscript_id] ?? null,
                    'stage'         => $row->stage,
                    'status'        => $row->status,
                    'reason'        => implode('; ', $reasons[$row->id]['lines'] ?? []) ?: null,
                    'due'           => $row->scheduled_end_date?->toDateString(),
                ])->values(),
            ]);
        }

        return view('needs-attention.index', compact('counts', 'items', 'category', 'reasons', 'links'));
    }

    /**
     * The workflow page of this manuscript for the role the user holds on it. No stage is passed,
     * so each workflow controller opens the manuscript's current stage. Null when the user has no
     * manuscript page of their own (e.g. publication director), so the title stays plain text.
     */
    private function manuscriptUrl(User $user, Manuscript $manuscript): ?string
    {
        $manuscript->loadMissing('journal');
        $id = (int) $user->id;

        return match (true) {
            $user->hasRole('eic') && (int) $manuscript->journal?->eic_id === $id
                => route('eic.manuscripts.stage', $manuscript),
            $user->hasRole('editor') && (int) $manuscript->assigned_editor_id === $id
                => route('editor.manuscripts.stage', $manuscript),
            $user->hasRole('twg_coordinator') && (int) $manuscript->journal?->twg_coordinator_id === $id,
            $user->hasRole('twg_member') && in_array($id, [(int) $manuscript->assigned_copyeditor_id, (int) $manuscript->assigned_typesetter_id], true)
                => route('twg.manuscripts.stage', $manuscript),
            $user->hasRole('reviewer') && $manuscript->reviewers()->where('users.id', $id)->exists()
                => route('reviewer.manuscripts.show', $manuscript),
            $user->hasRole('author') && (int) $manuscript->user_id === $id
                => route('author.manuscripts.stage', $manuscript),
            default => null,
        };
    }
}
