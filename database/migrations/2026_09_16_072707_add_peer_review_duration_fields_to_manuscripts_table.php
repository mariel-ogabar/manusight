<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            // RF-2 duration start. Deliberately NOT reviewer_assigned_at and
            // NOT the moment stage flips to 'peer_review' (that happens at
            // Author Agreement, before any editor/reviewer activity exists).
            // Set once, in EicDashboardController::assignEditor(), the first
            // moment actual peer-review handling begins.
            $table->timestamp('peer_review_started_at')
                ->nullable()
                ->after('reviewer_assigned_at');

            // RF-2 duration end. Set in EicDashboardController::submitFinalDecision()
            // for ALL FOUR decisions (accept, minor_revision, major_revision,
            // reject) — all four exit the 'peer_review' stage, and completion
            // must never depend on the last reviewer's completed_at.
            $table->timestamp('peer_review_completed_at')
                ->nullable()
                ->after('peer_review_started_at');

            // Ground truth for RF-2, mirrors actual_initial_assessment_days.
            // peer_review_completed_at - peer_review_started_at, in days.
            $table->decimal('actual_peer_review_days', 5, 2)
                ->nullable()
                ->after('peer_review_completed_at');
        });
    }

    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropColumn([
                'peer_review_started_at',
                'peer_review_completed_at',
                'actual_peer_review_days',
            ]);
        });
    }
};