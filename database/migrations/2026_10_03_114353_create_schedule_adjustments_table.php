<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Append-only audit trail: rows are inserted, never updated or
        // deleted, so there is no updated_at column.
        Schema::create('schedule_adjustments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('manuscript_id')
                ->constrained()
                ->onDelete('cascade');

            $table->string('stage');

            // Nullable + nullOnDelete so the audit row outlives the user.
            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            // manual_adjust, apply_ml, keep_schedule, lock, unlock,
            // cascade_shift, request_approved
            $table->string('action');

            $table->unsignedSmallInteger('previous_duration')->nullable();
            $table->unsignedSmallInteger('new_duration')->nullable();
            $table->date('previous_start')->nullable();
            $table->date('previous_end')->nullable();
            $table->date('new_start')->nullable();
            $table->date('new_end')->nullable();

            $table->string('reason', 255)->nullable();

            $table->timestamp('created_at')->nullable();

            $table->index(['manuscript_id', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_adjustments');
    }
};
