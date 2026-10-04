<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** schedule_adjustments.action => workflow_audit_logs.event_type */
    private const ACTION_MAP = [
        'manual_adjust'    => 'MANUALLY_ADJUSTED',
        'cascade_shift'    => 'MANUALLY_ADJUSTED',
        'request_approved' => 'MANUALLY_ADJUSTED',
        'apply_ml'         => 'ML_UPDATE_ACCEPTED',
        'keep_schedule'    => 'ML_UPDATE_REJECTED',
        'lock'             => 'LOCKED',
        'unlock'           => 'UNLOCKED',
    ];

    public function up(): void
    {
        // Append-only: rows are inserted, never updated or deleted, so there is
        // no updated_at. schedule_adjustments stays (the timeline history reads it).
        Schema::create('workflow_audit_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('manuscript_id')
                ->constrained()
                ->onDelete('cascade');

            $table->string('stage')->nullable();
            $table->string('event_type', 48);

            // JSON-encoded scalar or object (a duration, a date, a status, ...).
            $table->json('previous_value')->nullable();
            $table->json('new_value')->nullable();

            // Null = the system (monitor, ML observer). Survives user deletion.
            $table->foreignId('performed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('reason', 255)->nullable();

            $table->timestamp('created_at')->nullable();

            $table->index(['manuscript_id', 'stage']);
            $table->index('event_type');
        });

        $this->backfillAuditLogs();
    }

    /**
     * Mirror existing schedule_adjustments rows into workflow_audit_logs,
     * keeping their timestamps. Public so a test can run it directly.
     * The original action is preserved inside new_value.
     */
    public function backfillAuditLogs(): int
    {
        $count = 0;

        DB::table('schedule_adjustments')->orderBy('id')->chunk(200, function ($rows) use (&$count) {
            $batch = [];

            foreach ($rows as $row) {
                $batch[] = [
                    'manuscript_id'  => $row->manuscript_id,
                    'stage'          => $row->stage,
                    'event_type'     => self::ACTION_MAP[$row->action] ?? 'MANUALLY_ADJUSTED',
                    'previous_value' => json_encode([
                        'duration' => $row->previous_duration,
                        'start'    => $row->previous_start,
                        'end'      => $row->previous_end,
                    ]),
                    'new_value'      => json_encode([
                        'duration' => $row->new_duration,
                        'start'    => $row->new_start,
                        'end'      => $row->new_end,
                        'action'   => $row->action,
                    ]),
                    'performed_by'   => $row->user_id,
                    'reason'         => $row->reason,
                    'created_at'     => $row->created_at,
                ];
            }

            DB::table('workflow_audit_logs')->insert($batch);
            $count += count($batch);
        });

        return $count;
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_audit_logs');
    }
};
