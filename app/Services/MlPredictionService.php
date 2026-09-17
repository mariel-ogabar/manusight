<?php

namespace App\Services;

use App\Models\MlPrediction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;
use App\Models\Manuscript;

class MlPredictionService
{
    /**
     * Call the FastAPI /predict endpoint for the given RF-1 placeholder
     * row and fill in predicted_days/predicted_at/model_version on
     * success. On ANY failure (service down, timeout, non-200, malformed
     * response) this logs the problem and leaves the row untouched —
     * a flaky or offline ML service must never break manuscript submission.
     */
    public function predictInitialAssessment(MlPrediction $prediction): void
    {
        $features = $prediction->input_features ?? [];

        try {
            $response = Http::timeout(config('services.ml_service.timeout', 3))
                ->post(rtrim(config('services.ml_service.url'), '/') . '/predict', [
                    'subject_area' => $features['subject_area'] ?? null,
                    'eic_workload' => $features['eic_workload'] ?? 0,
                    'avg_eic_duration' => $features['avg_eic_duration'] ?? null,
                ]);

            if (! $response->successful()) {
                Log::warning('MlPredictionService: /predict returned a non-2xx response.', [
                    'ml_prediction_id' => $prediction->id,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return;
            }

            $predictedDays = $response->json('predicted_duration_days');
            $modelVersion = $response->json('model_version');

            if ($predictedDays === null || $modelVersion === null) {
                Log::warning('MlPredictionService: /predict response missing expected fields.', [
                    'ml_prediction_id' => $prediction->id,
                    'body' => $response->body(),
                ]);

                return;
            }

            $prediction->update([
                'predicted_days' => $predictedDays,
                'model_version' => $modelVersion,
                'predicted_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('MlPredictionService: /predict call failed.', [
                'ml_prediction_id' => $prediction->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Call the FastAPI /predict/production endpoint for TWG production phase 
     * and save/update the prediction inside the ml_predictions table.
     */
    public function getProductionPrediction(Manuscript $manuscript, int $ceWorkload, int $tsWorkload, float $avgCeDuration = 0.0, 
        float $avgTsDuration = 0.0): ?float
    {
        try {
            $response = Http::timeout(config('services.ml_service.timeout', 3))
                ->post(rtrim(config('services.ml_service.url'), '/') . '/predict/production', [
                    'subject_area' => $manuscript->subjectArea->name ?? $manuscript->subject_area,
                    'number_of_pages' => $manuscript->page_count ?? 1,
                    'twg_copyeditor_workload' => $ceWorkload,
                    'twg_typesetter_workload' => $tsWorkload,
                    'avg_copyediting_duration' => $avgCeDuration,
                    'avg_typesetter_duration' => $avgTsDuration
                ]);

            if (! $response->successful()) {
                Log::warning('MlPredictionService: /predict/production returned a non-2xx response.', [
                    'manuscript_id' => $manuscript->id ?? null,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return null;
            }

            $predictedDays = $response->json('predicted_duration_days');
            $modelVersion = $response->json('model_version');

            if ($predictedDays === null) {
                Log::warning('MlPredictionService: /predict/production response missing predicted_duration_days.', [
                    'manuscript_id' => $manuscript->id ?? null,
                    'body' => $response->body(),
                ]);

                return null;
            }

            // I-save o i-update ang prediction sa ml_predictions table para sa production stage
            MlPrediction::updateOrCreate(
                [
                    'manuscript_id' => $manuscript->id,
                    'stage' => 'production',
                ],
                [
                    'model_version' => $modelVersion ?? 'rf4_v1',
                    'input_features' => [
                        'subject_area' => $manuscript->subjectArea->name ?? $manuscript->subject_area,
                        'number_of_pages' => $manuscript->page_count ?? 1,
                        'twg_copyeditor_workload' => $ceWorkload,
                        'twg_typesetter_workload' => $tsWorkload,
                        'avg_copyediting_duration' => $avgCeDuration,
                        'avg_typesetter_duration' => $avgTsDuration
                    ],
                    'predicted_days' => $predictedDays,
                    'predicted_at' => now(),
                ]
            );

            return (float) $predictedDays;

        } catch (Throwable $e) {
            Log::warning('MlPredictionService: /predict/production call failed.', [
                'manuscript_id' => $manuscript->id ?? null,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * RF-2 early estimate. Called once, at manuscript submission
     * (ManuscriptController::store()), before any editor or reviewer
     * exists. Deliberately mirrors predictInitialAssessment()'s shape —
     * same fail-safe behavior: any error just leaves the placeholder row
     * (predicted_days null) untouched, never breaks submission.
     */
    public function predictPeerReviewEarly(MlPrediction $prediction): void
    {
        $features = $prediction->input_features ?? [];

        try {
            $response = Http::timeout(config('services.ml_service.timeout', 3))
                ->post(rtrim(config('services.ml_service.url'), '/') . '/predict-peer-review-early', [
                    'subject_area' => $features['subject_area'] ?? null,
                    'page_count' => $features['page_count'] ?? null,
                ]);

            if (! $response->successful()) {
                Log::warning('MlPredictionService: /predict-peer-review-early returned a non-2xx response.', [
                    'ml_prediction_id' => $prediction->id,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return;
            }

            $predictedDays = $response->json('predicted_duration_days');
            $modelVersion = $response->json('model_version') ?? MlPrediction::RF2_EARLY_MODEL_VERSION;

            if ($predictedDays === null) {
                Log::warning('MlPredictionService: /predict-peer-review-early response missing predicted_duration_days.', [
                    'ml_prediction_id' => $prediction->id,
                    'body' => $response->body(),
                ]);

                return;
            }

            $prediction->update([
                'predicted_days' => $predictedDays,
                'model_version' => $modelVersion,
                'predicted_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('MlPredictionService: /predict-peer-review-early call failed.', [
                'ml_prediction_id' => $prediction->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * RF-3 speculative early estimate. Called once, at manuscript
     * submission (ManuscriptController::store()), alongside RF-1 and
     * RF-2's placeholders — before it's even known whether this
     * manuscript will ever enter Revision. Mirrors
     * predictInitialAssessment()'s shape: any error just leaves the
     * placeholder row (predicted_days null) untouched, never breaks
     * submission.
     *
     * NOTE: endpoint path assumed as /predict-revision-early to match
     * RF-2's hyphenated route naming (/predict-peer-review-early). This
     * must be confirmed against the actual FastAPI routes once the RF-3
     * models are added to main.py — do not treat this as settled.
     */
    public function predictRevisionEarly(MlPrediction $prediction): void
    {
        $features = $prediction->input_features ?? [];

        try {
            $response = Http::timeout(config('services.ml_service.timeout', 3))
                ->post(rtrim(config('services.ml_service.url'), '/') . '/predict-revision-early', [
                    'subject_area' => $features['subject_area'] ?? null,
                    'page_count' => $features['page_count'] ?? null,
                ]);

            if (! $response->successful()) {
                Log::warning('MlPredictionService: /predict-revision-early returned a non-2xx response.', [
                    'ml_prediction_id' => $prediction->id,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return;
            }

            $predictedDays = $response->json('predicted_duration_days');
            $modelVersion = $response->json('model_version') ?? MlPrediction::RF3_EARLY_MODEL_VERSION;

            if ($predictedDays === null) {
                Log::warning('MlPredictionService: /predict-revision-early response missing predicted_duration_days.', [
                    'ml_prediction_id' => $prediction->id,
                    'body' => $response->body(),
                ]);

                return;
            }

            $prediction->update([
                'predicted_days' => $predictedDays,
                'model_version' => $modelVersion,
                'predicted_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('MlPredictionService: /predict-revision-early call failed.', [
                'ml_prediction_id' => $prediction->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * RF-3 recalculation. Called once per Revision episode, from
     * EicDashboardController::submitFinalDecision() the moment the EIC
     * selects minor_revision or major_revision — the same event that
     * sets revision_started_at. Revision-type and peer-review outcome
     * info is now available.
     *
     * Locked storage decision (option b, same as RF-2): one row per
     * manuscript+stage. The prediction currently sitting on the row
     * (the speculative early estimate, or an earlier episode's
     * recalculation) is snapshotted into input_features['early_prediction']
     * before being overwritten — never added as a second row.
     *
     * On any failure, the row is left completely untouched — including
     * the snapshot — so a flaky ML service can never silently blank out
     * an existing estimate.
     *
     * NOTE: endpoint path assumed as /predict-revision-recalc to match
     * RF-2's naming (/predict-peer-review-recalc). Confirm against the
     * actual FastAPI routes before relying on this.
     */
    public function predictRevision(MlPrediction $prediction, array $revisionFeatures): void
    {
        $existingFeatures = $prediction->input_features ?? [];

        $earlyPrediction = $existingFeatures['early_prediction'] ?? (
            $prediction->predicted_days !== null
                ? [
                    'predicted_days' => (float) $prediction->predicted_days,
                    'model_version' => $prediction->model_version,
                    'predicted_at' => optional($prediction->predicted_at)->toIso8601String(),
                ]
                : null
        );

        try {
            $response = Http::timeout(config('services.ml_service.timeout', 3))
                ->post(rtrim(config('services.ml_service.url'), '/') . '/predict-revision-recalc', $revisionFeatures);

            if (! $response->successful()) {
                Log::warning('MlPredictionService: /predict-revision-recalc returned a non-2xx response.', [
                    'ml_prediction_id' => $prediction->id,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return;
            }

            $predictedDays = $response->json('predicted_duration_days');
            $modelVersion = $response->json('model_version') ?? MlPrediction::RF3_RECALC_MODEL_VERSION;

            if ($predictedDays === null) {
                Log::warning('MlPredictionService: /predict-revision-recalc response missing predicted_duration_days.', [
                    'ml_prediction_id' => $prediction->id,
                    'body' => $response->body(),
                ]);

                return;
            }

            $prediction->update([
                'predicted_days' => $predictedDays,
                'model_version' => $modelVersion,
                'predicted_at' => now(),
                'input_features' => array_merge($existingFeatures, [
                    'early_prediction' => $earlyPrediction,
                    'current_prediction_inputs' => $revisionFeatures,
                ]),
            ]);
        } catch (Throwable $e) {
            Log::warning('MlPredictionService: /predict-revision-recalc call failed.', [
                'ml_prediction_id' => $prediction->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * RF-2 recalculation. Called once, from EditorController::assignReviewers(),
     * the first time reviewers are actually assigned to this manuscript —
     * same event that sets reviewer_assigned_at. Reviewer-specific info
     * is now available.
     *
     * Locked storage decision (option b): one row per manuscript+stage.
     * The prediction currently sitting on the row (still the early
     * estimate, or an earlier recalculation) is snapshotted into
     * input_features['early_prediction'] before being overwritten —
     * never added as a second row, so the timeline can always just read
     * predicted_days/model_version/predicted_at for "the current
     * estimate" without picking between rows.
     *
     * On any failure, the row is left completely untouched — including
     * the snapshot — so a flaky ML service can never silently blank out
     * an existing estimate.
     */
    public function predictPeerReviewRecalc(MlPrediction $prediction, array $reviewerFeatures): void
    {
        $existingFeatures = $prediction->input_features ?? [];

        $earlyPrediction = $existingFeatures['early_prediction'] ?? (
            $prediction->predicted_days !== null
                ? [
                    'predicted_days' => (float) $prediction->predicted_days,
                    'model_version' => $prediction->model_version,
                    'predicted_at' => optional($prediction->predicted_at)->toIso8601String(),
                ]
                : null
        );

        try {
            $response = Http::timeout(config('services.ml_service.timeout', 3))
                ->post(rtrim(config('services.ml_service.url'), '/') . '/predict-peer-review-recalc', $reviewerFeatures);

            if (! $response->successful()) {
                Log::warning('MlPredictionService: /predict-peer-review-recalc returned a non-2xx response.', [
                    'ml_prediction_id' => $prediction->id,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return;
            }

            $predictedDays = $response->json('predicted_duration_days');
            $modelVersion = $response->json('model_version') ?? MlPrediction::RF2_RECALC_MODEL_VERSION;

            if ($predictedDays === null) {
                Log::warning('MlPredictionService: /predict-peer-review-recalc response missing predicted_duration_days.', [
                    'ml_prediction_id' => $prediction->id,
                    'body' => $response->body(),
                ]);

                return;
            }

            $prediction->update([
                'predicted_days' => $predictedDays,
                'model_version' => $modelVersion,
                'predicted_at' => now(),
                'input_features' => array_merge($existingFeatures, [
                    'early_prediction' => $earlyPrediction,
                    'current_prediction_inputs' => $reviewerFeatures,
                ]),
            ]);
        } catch (Throwable $e) {
            Log::warning('MlPredictionService: /predict-peer-review-recalc call failed.', [
                'ml_prediction_id' => $prediction->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Call the FastAPI /predict/publication endpoint for the publication phase 
     * and save/update the prediction inside the ml_predictions table.
     */
    public function getPublicationPrediction(Manuscript $manuscript, int $issueBacklog, int $staffWorkload): ?float
    {
        try {
            $response = Http::timeout(config('services.ml_service.timeout', 3))
                ->post(rtrim(config('services.ml_service.url'), '/') . '/predict/publication', [
                    'subject_area' => $manuscript->subjectArea->name ?? $manuscript->subject_area,
                    'number_of_pages' => $manuscript->page_count ?? 1,
                    'issue_volume_backlog' => $issueBacklog,
                    'editorial_indexing_staff_workload' => $staffWorkload,
                ]);

            if (! $response->successful()) {
                Log::warning('MlPredictionService: /predict/publication returned a non-2xx response.', [
                    'manuscript_id' => $manuscript->id ?? null,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return null;
            }

            $predictedDays = $response->json('predicted_days');
            $modelVersion = $response->json('model_version');

            if ($predictedDays === null) {
                Log::warning('MlPredictionService: /predict/publication response missing predicted_days.', [
                    'manuscript_id' => $manuscript->id ?? null,
                    'body' => $response->body(),
                ]);

                return null;
            }

            MlPrediction::updateOrCreate(
                [
                    'manuscript_id' => $manuscript->id,
                    'stage' => 'publication',
                ],
                [
                    'model_version' => $modelVersion ?? 'rf5_v1',
                    'input_features' => [
                        'subject_area' => $manuscript->subjectArea->name ?? $manuscript->subject_area,
                        'number_of_pages' => $manuscript->page_count ?? 1,
                        'issue_volume_backlog' => $issueBacklog,
                        'editorial_indexing_staff_workload' => $staffWorkload,
                    ],
                    'predicted_days' => $predictedDays,
                    'predicted_at' => now(),
                ]
            );

            return (float) $predictedDays;

        } catch (Throwable $e) {
            Log::warning('MlPredictionService: /predict/publication call failed.', [
                'manuscript_id' => $manuscript->id ?? null,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }
}