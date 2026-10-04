<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stage_schedules', function (Blueprint $table) {
            $table->id();

            $table->foreignId('manuscript_id')
                ->constrained()
                ->onDelete('cascade');

            // Same vocabulary as ml_predictions.stage: initial_assessment,
            // peer_review, revision, production, publication. Plain string,
            // not an enum, so it matches how the rest of the app stores stages.
            $table->string('stage');

            // Display/calculation order, 1..5. Stored so ordering never
            // depends on string comparison of stage names.
            $table->unsignedTinyInteger('position');

            // --- Three separate timelines. Never merge these. ---

            // 1. ML Estimated Timeline. Mirror of the latest
            // ml_predictions.predicted_days (kept as decimal to preserve the
            // raw model output). Only the ML observer/initializer writes it.
            $table->decimal('ml_estimated_duration', 5, 2)->nullable();
            $table->decimal('previous_ml_estimated_duration', 5, 2)->nullable();

            // 2. System Scheduled Timeline. Whole calendar days — date
            // math needs integers. Only the EIC (via TimelineScheduler)
            // changes these.
            $table->unsignedSmallInteger('manual_adjusted_duration')->nullable();
            $table->unsignedSmallInteger('scheduled_duration');
            $table->date('scheduled_start_date')->nullable();
            $table->date('scheduled_end_date')->nullable(); // inclusive

            // 3. Actual Timeline. Written only from the existing
            // actual-duration hooks; never touches the columns above.
            $table->date('actual_start_date')->nullable();
            $table->date('actual_end_date')->nullable();
            $table->decimal('actual_duration', 5, 2)->nullable();

            $table->boolean('is_locked')->default(false);
            $table->boolean('is_skipped')->default(false); // e.g. revision on accept
            $table->boolean('is_manually_adjusted')->default(false);

            // True when a recalculated ML value differs from the scheduled
            // duration and the EIC has not yet chosen Apply / Keep.
            $table->boolean('ml_update_pending')->default(false);

            $table->timestamps();

            $table->unique(['manuscript_id', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stage_schedules');
    }
};
