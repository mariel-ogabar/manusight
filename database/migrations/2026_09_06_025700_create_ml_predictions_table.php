<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ml_predictions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('manuscript_id')
                ->constrained()
                ->onDelete('cascade');

            // Which workflow stage this row belongs to — 'initial_assessment'
            // for RF-1, and 'peer_review' / 'revision' / 'production' /
            // 'publication' for RF-2 through RF-5 once those exist. Kept as
            // a plain string (matches how manuscripts.stage already works)
            // rather than an enum, since new stage models may be added.
            $table->string('stage');

            // Which trained model produced this prediction, e.g. 'rf1_v1'.
            // Bump this string whenever the model is retrained on a
            // different feature set (e.g. after dropping completeness_flag)
            // so old and new predictions are never silently compared as if
            // they came from the same model.
            $table->string('model_version');

            // Snapshot of exactly what was fed into the model at prediction
            // time (e.g. {"subject_area": "...", "eic_workload": 4,
            // "avg_eic_duration": 3.8}). Stored as JSON rather than fixed
            // columns because the feature set differs per stage/model and
            // will change over time as models get retrained.
            $table->json('input_features')->nullable();

            // The model's output. Nullable so a placeholder row can be
            // created at stage-start before the ML service is wired up,
            // and filled in once it is.
            $table->decimal('predicted_days', 5, 2)->nullable();

            // Ground truth, filled in once the stage actually ends. This is
            // what eventually replaces the synthetic training data.
            $table->decimal('actual_days', 5, 2)->nullable();

            // When the prediction was made — distinct from created_at so a
            // placeholder row's creation time doesn't get confused with the
            // moment a real prediction was actually generated.
            $table->timestamp('predicted_at')->nullable();

            $table->timestamps();

            // Fast lookup for "find the open prediction row for this
            // manuscript's current stage" (used when closing the loop with
            // an actual duration).
            $table->index(['manuscript_id', 'stage']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ml_predictions');
    }
};