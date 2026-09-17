<?php

namespace App\Console\Commands;

use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Services\MlPredictionService;
use Illuminate\Console\Command;

class BackfillMlPredictions extends Command
{
    /**
     * --manuscript=ID limits the run to one manuscript (handy for testing).
     * --stage=initial_assessment|peer_review|production limits to one stage.
     * --dry-run lists what would be re-predicted without calling FastAPI.
     */
    protected $signature = 'ml:backfill-predictions
        {--manuscript= : Only backfill this manuscript ID}
        {--stage= : Only backfill this stage (initial_assessment, peer_review, production)}
        {--dry-run : List affected rows without calling the ML service}';

    protected $description = 'Re-run ML predictions for existing ml_predictions rows still stuck with a null predicted_days (e.g. rows created while the Laravel<->FastAPI field-name bug was live).';

    public function handle(MlPredictionService $mlService): int
    {
        $query = MlPrediction::whereNull('predicted_days')
            ->with('manuscript.subjectArea');

        if ($manuscriptId = $this->option('manuscript')) {
            $query->where('manuscript_id', $manuscriptId);
        }

        if ($stage = $this->option('stage')) {
            $query->where('stage', $stage);
        }

        $rows = $query->get();

        if ($rows->isEmpty()) {
            $this->info('No null-predicted_days rows found matching those filters.');
            return self::SUCCESS;
        }

        $this->info("Found {$rows->count()} row(s) with predicted_days still null.");

        $handled = 0;
        $skipped = 0;

        foreach ($rows as $prediction) {
            $manuscript = $prediction->manuscript;

            if (! $manuscript) {
                $this->warn("  #{$prediction->id} ({$prediction->stage}): manuscript missing, skipping.");
                $skipped++;
                continue;
            }

            $label = "  #{$prediction->id} manuscript={$manuscript->id} stage={$prediction->stage}";

            if ($this->option('dry-run')) {
                $this->line("{$label} — would re-predict");
                continue;
            }

            match ($prediction->stage) {
                'initial_assessment' => $mlService->predictInitialAssessment($prediction),
                'peer_review' => $mlService->predictPeerReviewEarly($prediction),
                'production' => $mlService->getProductionPrediction(
                    $manuscript,
                    (int) ($prediction->input_features['twg_copyeditor_workload'] ?? 0),
                    (int) ($prediction->input_features['twg_typesetter_workload'] ?? 0),
                    (float) ($prediction->input_features['avg_copyediting_duration'] ?? 0.0),
                    (float) ($prediction->input_features['avg_typesetter_duration'] ?? 0.0),
                ),
                default => null,
            };

            $prediction->refresh();

            if ($prediction->predicted_days !== null) {
                $this->info("{$label} — predicted_days now {$prediction->predicted_days}");
                $handled++;
            } else {
                $this->warn("{$label} — still null after retry, check storage/logs/laravel.log");
                $skipped++;
            }
        }

        if (! $this->option('dry-run')) {
            $this->info("Done. {$handled} updated, {$skipped} still null (service down or model missing).");
        }

        // Note: peer-review rows where reviewers were already assigned
        // before this fix went in never got their RF-2 recalculation either
        // — that call only fires once, from EditorController::
        // assignReviewers(), which has already happened for them. Recalc
        // needs the live reviewer-feature snapshot the controller builds at
        // that moment, which isn't safely re-derivable after the fact, so
        // it's intentionally NOT backfilled here. If an exact "recalculated"
        // estimate matters for those specific manuscripts, re-trigger it
        // manually (e.g. a targeted tinker call to
        // MlPredictionService::predictPeerReviewRecalc() with freshly
        // computed reviewer features) rather than via this command.

        return self::SUCCESS;
    }
}