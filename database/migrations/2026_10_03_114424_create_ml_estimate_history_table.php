<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ml_predictions keeps one overwritten row per (manuscript, stage).
        // This table keeps every value the model ever produced, so earlier
        // estimates are not lost when a recalculation overwrites the row.
        Schema::create('ml_estimate_history', function (Blueprint $table) {
            $table->id();

            $table->foreignId('manuscript_id')
                ->constrained()
                ->onDelete('cascade');

            $table->string('stage');
            $table->string('model_version');
            $table->decimal('estimated_days', 5, 2);
            $table->timestamp('recorded_at');

            $table->index(['manuscript_id', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ml_estimate_history');
    }
};
