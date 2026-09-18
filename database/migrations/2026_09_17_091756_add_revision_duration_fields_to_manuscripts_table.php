<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            // RF-3 duration start. Set in
            // EicDashboardController::submitFinalDecision() when the
            // decision is 'minor_revision' or 'major_revision' — the
            // same moment the manuscript's stage flips to 'revision'.
            // Guarded so a manuscript entering a second Revision episode
            // (after another peer-review round) gets a fresh start
            // timestamp rather than keeping the first episode's value —
            // see the guard logic in submitFinalDecision().
            $table->timestamp('revision_started_at')
                ->nullable()
                ->after('actual_peer_review_days');

            // RF-3 duration end. Set in
            // ManuscriptController::storeRevision() when the author
            // submits the revised manuscript — the point the existing
            // workflow treats as the end of the Revision stage.
            $table->timestamp('revision_completed_at')
                ->nullable()
                ->after('revision_started_at');

            // Ground truth for RF-3, mirrors actual_peer_review_days.
            // revision_completed_at - revision_started_at, in days.
            // Never produced by a prediction call — see
            // ManuscriptController::storeRevision().
            $table->decimal('actual_revision_days', 5, 2)
                ->nullable()
                ->after('revision_completed_at');
        });
    }

    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropColumn([
                'revision_started_at',
                'revision_completed_at',
                'actual_revision_days',
            ]);
        });
    }
};
