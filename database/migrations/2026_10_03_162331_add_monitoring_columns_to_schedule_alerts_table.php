<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedule_alerts', function (Blueprint $table) {
            // AlertPriority value. Existing rows are warnings.
            $table->string('priority', 16)->default('warning')->after('type');

            // Escalation ladder position (0 = responsible user) and when it last rose.
            $table->unsignedTinyInteger('escalation_level')->default(0)->after('priority');
            $table->timestamp('last_escalated_at')->nullable()->after('escalation_level');

            // "manuscript:stage:type:level". Held ONLY while the alert is open and
            // released (set to null) on resolve, so a condition that clears and later
            // returns can raise a fresh alert. Existing rows stay null.
            $table->string('dedupe_key')->nullable()->unique()->after('message');

            $table->string('action_url', 500)->nullable()->after('dedupe_key');
            $table->json('meta')->nullable()->after('action_url');

            // 'auto' (condition cleared / stage completed) or 'manual'.
            $table->string('resolution_type', 16)->nullable()->after('resolved_at');
            $table->foreignId('resolved_by')
                ->nullable()
                ->after('resolution_type')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('schedule_alerts', function (Blueprint $table) {
            $table->dropUnique(['dedupe_key']);
            $table->dropConstrainedForeignId('resolved_by');
            $table->dropColumn([
                'priority',
                'escalation_level',
                'last_escalated_at',
                'dedupe_key',
                'action_url',
                'meta',
                'resolution_type',
            ]);
        });
    }
};
