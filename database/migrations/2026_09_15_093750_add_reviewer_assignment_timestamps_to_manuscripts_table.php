<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->timestamp('initial_assessment_completed_at')
                ->nullable()
                ->after('actual_initial_assessment_days');

            $table->timestamp('reviewer_assigned_at')
                ->nullable()
                ->after('initial_assessment_completed_at');
        });
    }

    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropColumn([
                'initial_assessment_completed_at',
                'reviewer_assigned_at',
            ]);
        });
    }
};