<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stage_schedules', function (Blueprint $table) {
            // Cached snapshot of the computed StageStatus (the evaluator is the
            // source of truth; this column only makes dashboards cheap to query).
            $table->string('status', 32)->default('on_track')->after('ml_update_pending');
            $table->timestamp('status_changed_at')->nullable()->after('status');

            // The deadline as first scheduled. Never rewritten after initialize,
            // so extensions can always show "original vs. current".
            $table->date('original_scheduled_end_date')->nullable()->after('scheduled_end_date');
            $table->unsignedSmallInteger('original_scheduled_duration')->nullable()->after('scheduled_duration');

            $table->index('status');
        });

        // Existing rows: the best "original" we still have is the current value.
        DB::table('stage_schedules')->whereNull('original_scheduled_end_date')->update([
            'original_scheduled_end_date' => DB::raw('scheduled_end_date'),
        ]);
        DB::table('stage_schedules')->whereNull('original_scheduled_duration')->update([
            'original_scheduled_duration' => DB::raw('scheduled_duration'),
        ]);

        // Finished stages are already "completed"; everything else is
        // recomputed by the monitor on its first run.
        DB::table('stage_schedules')->whereNotNull('actual_end_date')->update([
            'status' => 'completed',
        ]);
    }

    public function down(): void
    {
        Schema::table('stage_schedules', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn([
                'status',
                'status_changed_at',
                'original_scheduled_end_date',
                'original_scheduled_duration',
            ]);
        });
    }
};
