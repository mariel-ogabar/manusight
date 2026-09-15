<?php

namespace App\Services;

use App\Models\MlPrediction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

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
}