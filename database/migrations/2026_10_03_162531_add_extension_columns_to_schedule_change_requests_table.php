<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedule_change_requests', function (Blueprint $table) {
            // 'duration' (existing behaviour) or 'extension' (a deadline extension).
            // An extension still fills proposed_duration with the resulting
            // duration so every existing reader keeps working.
            $table->string('type', 16)->default('duration')->after('stage');

            $table->unsignedSmallInteger('extension_days')->nullable()->after('proposed_duration');
            $table->date('previous_end_date')->nullable()->after('extension_days');
            $table->date('new_end_date')->nullable()->after('previous_end_date');

            // Role the requester acted in; needed because authors and reviewers
            // can now request extensions.
            $table->string('requested_by_role', 32)->nullable()->after('requested_by');
        });
    }

    public function down(): void
    {
        Schema::table('schedule_change_requests', function (Blueprint $table) {
            $table->dropColumn([
                'type',
                'extension_days',
                'previous_end_date',
                'new_end_date',
                'requested_by_role',
            ]);
        });
    }
};
