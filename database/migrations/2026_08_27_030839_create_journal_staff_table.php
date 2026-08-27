<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * journal_staff is the EIC-managed (and PD-overridable) roster of users
     * eligible to be assigned as editor/reviewer on a given journal's
     * manuscripts. It is the authoritative pool that the existing
     * per-manuscript assignment flows (EicDashboardController::assignEditor,
     * Editor\EditorController's reviewer picker) narrow their candidate
     * lists to. It does not itself represent an active manuscript
     * assignment — see Journal::activeEditors()/activeReviewers() for that.
     */
    public function up(): void
    {
        Schema::create('journal_staff', function (Blueprint $table) {
            $table->id();

            $table->foreignId('journal_id')
                ->constrained()
                ->onDelete('cascade');

            $table->foreignId('user_id')
                ->constrained('users')
                ->onDelete('cascade');

            // Role this user holds on this journal's roster.
            // Kept as a validated string (not a DB enum) so new roster
            // roles can be added later without a schema migration.
            $table->string('role');

            // Who added this roster entry — the EIC, or the Publication
            // Director when overriding on the EIC's behalf. Nullable so
            // backfilled/legacy rows (see the follow-up backfill migration)
            // don't need a synthetic actor.
            $table->foreignId('invited_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // A user can hold the same role only once per journal
            // (but may hold different roles, or the same role on a
            // different journal).
            $table->unique(['journal_id', 'user_id', 'role']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journal_staff');
    }
};