<?php

namespace App\Services;

use App\Models\HistoricalBaseline;
use App\Models\MlPrediction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class MlPredictionService
{

    /**
     * Shared HTTP client for every call to the Python ML service.
     *
     * The base URL is set once here, so callers only pass the endpoint
     * path (e.g. '/predict-peer-review-early'). If the configured URL is
     * empty or malformed we throw a RuntimeException that includes the
     * raw value — every caller already wraps this in try/catch, so a bad
     * config still degrades gracefully (and the log now says exactly what
     * value Laravel saw instead of Guzzle's generic "URI must include a
     * scheme and host").
     */
    private function httpClient()
    {
        $rawUrl = config('services.ml_service.url');
        $baseUrl = rtrim(trim((string) $rawUrl), '/');
        $token = config('services.ml_service.admin_token');

        if ($baseUrl === '' || ! filter_var($baseUrl, FILTER_VALIDATE_URL)) {
            throw new \RuntimeException(
                'Invalid ML service URL (services.ml_service.url = ' . var_export($rawUrl, true) . ').'
            );
        }

        $client = Http::baseUrl($baseUrl)
            ->timeout((int) config('services.ml_service.timeout', 15))
            ->acceptJson()
            ->asJson();

        if (! empty($token)) {
            $client = $client->withHeaders(['X-ML-Admin-Token' => $token]);
        }

        return $client;
    }

    /**
     * Step B5 — readiness-check + baseline-fallback, Early models only
     * (section 7 scope: RF1 and the four *Recalc methods are untouched).
     *
     * Polls the Python service's /models/status (added in Step A10),
     * cached for a few minutes so a burst of submissions doesn't hit it
     * once per manuscript. Any failure to reach or parse it — timeout,
     * non-2xx, service down — is treated as NOT_READY rather than
     * bubbling up, so a flaky ML service degrades to the historical
     * baseline instead of breaking the caller.
     */
    private function isEarlyModelReady(string $registryModelName): bool
    {
        try {
            $status = Cache::get('ml_models_status');

            if (! is_array($status) || $status === []) {
                $response = $this->httpClient()->get('/models/status');

                if (! $response->successful() || ! is_array($response->json()) || $response->json() === []) {
                    // Do NOT cache a failure: a brief ML outage must not mark
                    // every early model NOT_READY for the next 5 minutes.
                    Log::warning('MlPredictionService: /models/status returned no usable data — treating as NOT_READY.', [
                        'model' => $registryModelName,
                        'status' => $response->status(),
                    ]);

                    return false;
                }

                $status = $response->json();
                Cache::put('ml_models_status', $status, now()->addMinutes(5));
            }

            return ($status[$registryModelName]['status'] ?? null) === 'READY';
        } catch (Throwable $e) {
            Log::warning('MlPredictionService: /models/status check failed — treating as NOT_READY.', [
                'model' => $registryModelName,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Writes the ml:recalculate-baselines-computed mean_days for this stage
     * into the prediction row, tagged with a synthetic model_version so it
     * is never confused with a real trained model's output downstream.
     *
     * If no baseline row exists yet for this stage (e.g. very early in the
     * system's life, before enough manuscripts have closed that stage),
     * the row is left completely untouched and false is returned, so the
     * caller can fall through to calling the model (even a synthetic-only
     * one) instead of leaving the estimate blank. Returns true only when a
     * baseline was actually written.
     */
    private function applyHistoricalBaseline(MlPrediction $prediction, string $stage): bool
    {
        $baseline = HistoricalBaseline::where('stage', $stage)->first();

        if (! $baseline || $baseline->mean_days === null || $baseline->sample_size < 1) {
            Log::info('MlPredictionService: no historical baseline available yet for this stage — falling through to the model.', [
                'ml_prediction_id' => $prediction->id,
                'stage' => $stage,
            ]);

            return false;
        }

        $prediction->update([
            'predicted_days' => round((float) $baseline->mean_days, 2),
            'model_version' => 'historical_baseline_v1',
            'predicted_at' => now(),
        ]);

        return true;
    }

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
            $response = $this->httpClient()->post('/predict', [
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
     * RF-4 Production early estimate. Called once at manuscript submission.
     */
    public function predictProductionEarly(MlPrediction $prediction): void
    {
        if (! $this->isEarlyModelReady('rf4_early')
            && $this->applyHistoricalBaseline($prediction, 'production')) {
            return;
        }

        $features = $prediction->input_features ?? [];

        try {
            $response = $this->httpClient()->post('/predict-production-early', [
                'subject_area' => $features['subject_area'] ?? null,
                'page_count' => $features['page_count'] ?? null,
            ]);

            if (! $response->successful()) {
                Log::warning('MlPredictionService: /predict-production-early returned a non-2xx response.', [
                    'ml_prediction_id' => $prediction->id,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return;
            }

            $predictedDays = $response->json('predicted_duration_days');
            $modelVersion = $response->json('model_version') ?? 'rf4_early_v1';

            if ($predictedDays === null) {
                Log::warning('MlPredictionService: /predict-production-early response missing predicted_duration_days.', [
                    'ml_prediction_id' => $prediction->id,
                ]);
                return;
            }

            $prediction->update([
                'predicted_days' => $predictedDays,
                'model_version' => $modelVersion,
                'predicted_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('MlPredictionService: /predict-production-early call failed.', [
                'ml_prediction_id' => $prediction->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * RF-4 Production recalculation. Called once when TWG roles are assigned.
     */
    public function predictProductionRecalc(MlPrediction $prediction, array $productionFeatures): void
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
            $response = $this->httpClient()->post('/predict-production-recalc', $productionFeatures);

            if (! $response->successful()) {
                Log::warning('MlPredictionService: /predict-production-recalc returned a non-2xx response.', [
                    'ml_prediction_id' => $prediction->id,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return;
            }

            $predictedDays = $response->json('predicted_duration_days');
            $modelVersion = $response->json('model_version') ?? 'rf4_recalc_v1';

            if ($predictedDays === null) {
                Log::warning('MlPredictionService: /predict-production-recalc response missing predicted_duration_days.', [
                    'ml_prediction_id' => $prediction->id,
                ]);
                return;
            }

            $prediction->update([
                'predicted_days' => $predictedDays,
                'model_version' => $modelVersion,
                'predicted_at' => now(),
                'input_features' => array_merge($existingFeatures, [
                    'early_prediction' => $earlyPrediction,
                    'current_prediction_inputs' => $productionFeatures,
                ]),
            ]);
        } catch (Throwable $e) {
            Log::warning('MlPredictionService: /predict-production-recalc call failed.', [
                'ml_prediction_id' => $prediction->id,
                'error' => $e->getMessage(),
            ]);
        }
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
        if (! $this->isEarlyModelReady('rf2_early')
            && $this->applyHistoricalBaseline($prediction, 'peer_review')) {
            return;
        }

        $features = $prediction->input_features ?? [];

        try {
            $response = $this->httpClient()->post('/predict-peer-review-early', [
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
        if (! $this->isEarlyModelReady('rf3_early')
            && $this->applyHistoricalBaseline($prediction, 'revision')) {
            return;
        }

        $features = $prediction->input_features ?? [];

        try {
            $response = $this->httpClient()->post('/predict-revision-early', [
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
            $response = $this->httpClient()->post('/predict-revision-recalc', $revisionFeatures);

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
            $response = $this->httpClient()->post('/predict-peer-review-recalc', $reviewerFeatures);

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
     * RF-5 Publication early estimate. Called once at manuscript submission.
     */
    public function predictPublicationEarly(MlPrediction $prediction): void
    {
        if (! $this->isEarlyModelReady('rf5_early')
            && $this->applyHistoricalBaseline($prediction, 'publication')) {
            return;
        }

        $features = $prediction->input_features ?? [];

        try {
            $response = $this->httpClient()->post('/predict-publication-early', [
                    'subject_area' => $features['subject_area'] ?? null,
                    'page_count' => $features['page_count'] ?? null,
                ]);

            if (! $response->successful()) {
                Log::warning('MlPredictionService: /predict-publication-early returned a non-2xx response.', [
                    'ml_prediction_id' => $prediction->id,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return;
            }

            $predictedDays = $response->json('predicted_duration_days');
            $modelVersion = $response->json('model_version') ?? 'rf5_early_v1';

            if ($predictedDays === null) {
                Log::warning('MlPredictionService: /predict-publication-early response missing predicted_duration_days.', [
                    'ml_prediction_id' => $prediction->id,
                ]);
                return;
            }

            $prediction->update([
                'predicted_days' => $predictedDays,
                'model_version' => $modelVersion,
                'predicted_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('MlPredictionService: /predict-publication-early call failed.', [
                'ml_prediction_id' => $prediction->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * RF-5 Publication recalculation. Called when publication parameters are active.
     */
    public function predictPublicationRecalc(MlPrediction $prediction, array $publicationFeatures): void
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
            $response = $this->httpClient()->post('/predict-publication-recalc', $publicationFeatures);

            if (! $response->successful()) {
                Log::warning('MlPredictionService: /predict-publication-recalc returned a non-2xx response.', [
                    'ml_prediction_id' => $prediction->id,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return;
            }

            $predictedDays = $response->json('predicted_duration_days');
            $modelVersion = $response->json('model_version') ?? 'rf5_recalc_v1';

            if ($predictedDays === null) {
                Log::warning('MlPredictionService: /predict-publication-recalc response missing predicted_duration_days.', [
                    'ml_prediction_id' => $prediction->id,
                ]);
                return;
            }

            $prediction->update([
                'predicted_days' => $predictedDays,
                'model_version' => $modelVersion,
                'predicted_at' => now(),
                'input_features' => array_merge($existingFeatures, [
                    'early_prediction' => $earlyPrediction,
                    'current_prediction_inputs' => $publicationFeatures,
                ]),
            ]);
        } catch (Throwable $e) {
            Log::warning('MlPredictionService: /predict-publication-recalc call failed.', [
                'ml_prediction_id' => $prediction->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}