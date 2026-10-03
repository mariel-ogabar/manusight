<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_alerts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('manuscript_id')
                ->constrained()
                ->onDelete('cascade');

            $table->string('stage');

            // overdue, at_risk, late_start, running_long
            $table->string('type');

            $table->string('message');

            // Null while the condition is still true. Alerts are informational
            // only — they never change the schedule.
            $table->timestamp('resolved_at')->nullable();

            $table->timestamps();

            // Supports the "is there already an unresolved alert of this
            // type for this stage?" duplicate check.
            $table->index(['manuscript_id', 'stage', 'type', 'resolved_at'], 'schedule_alerts_open_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_alerts');
    }
};
