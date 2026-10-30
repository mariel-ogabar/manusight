<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\MlPrediction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class MlExportController extends Controller
{
    private const MANIFESTS = [
        'rf1-initial-assessment' => [
            'stage' => 'initial_assessment',
            'type' => 'flat',
            'top_level' => ['subject_area', 'eic_workload', 'avg_eic_duration'],
        ],
        'rf2-early' => [
            'stage' => 'peer_review',
            'type' => 'flat',
            'top_level' => ['subject_area', 'page_count'],
        ],
        'rf2-recalc' => [
            'stage' => 'peer_review',
            'type' => 'recalc',
            'top_level' => ['subject_area', 'page_count'],
            'nested' => [
                'reviewer_count', 'reviewer_workload', 'reviewer_avg_duration',
                'reviewer_response_rate', 'reviewer_subject_match_ratio',
            ],
        ],
        'rf3-early' => [
            'stage' => 'revision',
            'type' => 'flat',
            'top_level' => ['subject_area', 'page_count'],
        ],
        'rf3-recalc' => [
            'stage' => 'revision',
            'type' => 'recalc',
            'top_level' => ['subject_area', 'page_count'],
            'nested' => ['revision_type', 'peer_review_duration_days', 'reviewer_count'],
        ],
        'rf4-early' => [
            'stage' => 'production',
            'requires_started_at' => 'production_started_at',
            'type' => 'flat',
            'top_level' => ['subject_area', 'page_count'],
        ],
        'rf4-recalc' => [
            'stage' => 'production',
            'requires_started_at' => 'production_started_at',
            'type' => 'recalc',
            'top_level' => ['subject_area', 'page_count'],
            'nested' => [
                'twg_copyeditor_workload', 'twg_typesetter_workload',
                'avg_copyediting_duration', 'avg_typesetter_duration',
            ],
        ],
        'rf5-early' => [
            'stage' => 'publication',
            'requires_started_at' => 'publication_started_at',
            'type' => 'flat',
            'top_level' => ['subject_area', 'page_count'],
        ],
        'rf5-recalc' => [
            'stage' => 'publication',
            'requires_started_at' => 'publication_started_at',
            'type' => 'recalc',
            'top_level' => ['subject_area', 'page_count'],
            'nested' => ['issue_volume_backlog', 'editorial_indexing_staff_workload'],
        ],
    ];

    public function export(Request $request, string $model): JsonResponse
    {
        $manifest = self::MANIFESTS[$model] ?? null;

        if (! $manifest) {
            throw new NotFoundHttpException("Unknown export model slug: {$model}");
        }

        $query = MlPrediction::query()
            ->where('stage', $manifest['stage'])
            ->whereNotNull('actual_days')
            // UC28: withdrawn manuscripts are tagged out of ML training data.
            ->whereDoesntHave('manuscript', fn ($m) => $m->where('exclude_from_ml', true));

        // Leakage guard: 'flat'-type manifests are early-stage models and must
        // only ever see early-prediction rows; 'recalc'-type manifests must only
        // see recalculation rows. Both can share the same `stage` value, so
        // model_version is what actually distinguishes them.
        if ($manifest['type'] === 'flat') {
            $query->where('model_version', 'like', '%early%');
        } else {
            $query->where('model_version', 'like', '%recalc%');
        }

        // RF-4 / RF-5 targets changed meaning when the production and publication
        // start columns were added (the timeline feature): older rows were measured
        // from created_at / updated_at. Only rows whose manuscript recorded the
        // matching start column were measured the new way, so only those are exported.
        if (isset($manifest['requires_started_at'])) {
            $column = $manifest['requires_started_at'];
            $query->whereHas('manuscript', fn ($manuscript) => $manuscript->whereNotNull($column));
        }

        $rows = $query->cursor()->map(function (MlPrediction $prediction) use ($manifest) {
            $features = $prediction->input_features ?? [];

            $row = [];
            foreach ($manifest['top_level'] as $key) {
                $row[$key] = $features[$key] ?? null;
            }

            if ($manifest['type'] === 'recalc') {
                $nested = $features['current_prediction_inputs'] ?? null;

                if ($nested === null) {
                    return null;
                }

                foreach ($manifest['nested'] as $key) {
                    $row[$key] = $nested[$key] ?? null;
                }
            }

            if (in_array(null, $row, true)) {
                return null;
            }

            $row['target'] = (float) $prediction->actual_days;
            $row['manuscript_id'] = $prediction->manuscript_id;
            $row['predicted_at'] = optional($prediction->predicted_at)->toIso8601String();

            return $row;
        })->filter()->values();

        return response()->json([
            'model' => $model,
            'count' => $rows->count(),
            'data' => $rows,
        ]);
    }
}