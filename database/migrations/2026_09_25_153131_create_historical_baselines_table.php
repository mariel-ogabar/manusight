<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historical_baselines', function (Blueprint $table) {
            $table->id();

            // Matches ml_predictions.stage — one row per stage
            // ('initial_assessment', 'peer_review', 'revision',
            // 'production', 'publication'), not per model_version, since
            // the fallback fires before we know which model (early vs
            // recalc) would otherwise have served the prediction.
            $table->string('stage')->unique();

            $table->decimal('mean_days', 8, 4)->nullable();
            $table->decimal('median_days', 8, 4)->nullable();

            // How many actual_days rows fed this calculation — surfaced
            // so a near-empty baseline (e.g. n=2) can be flagged as
            // low-confidence later if needed, rather than silently trusted.
            $table->unsignedInteger('sample_size')->default(0);

            // When ml:recalculate-baselines last ran successfully for this
            // stage — distinct from updated_at so a failed/skipped run is
            // visually obvious.
            $table->timestamp('calculated_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historical_baselines');
    }
};