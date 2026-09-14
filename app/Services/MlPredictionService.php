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

            $predictedDays = $response->json('predicted_days');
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
    public function getProductionPrediction(Manuscript $manuscript, int $ceWorkload, int $tsWorkload): ?float
    {
        try {
            $response = Http::timeout(config('services.ml_service.timeout', 3))
                ->post(rtrim(config('services.ml_service.url'), '/') . '/predict/production', [
                    'subject_area' => $manuscript->subjectArea->name ?? $manuscript->subject_area,
                    'number_of_pages' => $manuscript->page_count ?? 1,
                    'twg_copyeditor_workload' => $ceWorkload,
                    'twg_typesetter_workload' => $tsWorkload,
                ]);

            if (! $response->successful()) {
                Log::warning('MlPredictionService: /predict/production returned a non-2xx response.', [
                    'manuscript_id' => $manuscript->id ?? null,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return null;
            }

            $predictedDays = $response->json('predicted_days');
            $modelVersion = $response->json('model_version');

            if ($predictedDays === null) {
                Log::warning('MlPredictionService: /predict/production response missing predicted_days.', [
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
     * Call the FastAPI /predict/publication endpoint for the Publication stage 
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

            $manuscript->update([
                'predicted_publication_days' => $predictedDays,
            ]);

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