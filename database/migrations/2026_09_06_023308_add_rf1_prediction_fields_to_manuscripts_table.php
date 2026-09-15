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
        Schema::table('manuscripts', function (Blueprint $table) {
            // RF-1 output: what the model predicted when the manuscript
            // entered Initial Assessment.
            $table->decimal('predicted_initial_assessment_days', 5, 2)
                ->nullable()
                ->after('subject_area_id');

            // Ground truth: filled in once the EIC records a final
            // approve/reject decision in EicDashboardController::assessInitial().
            // Used both to display predicted-vs-actual and, later, to replace
            // the synthetic training data with real logged durations.
            $table->decimal('actual_initial_assessment_days', 5, 2)
                ->nullable()
                ->after('predicted_initial_assessment_days');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropColumn([
                'predicted_initial_assessment_days',
                'actual_initial_assessment_days',
            ]);
        });
    }
};