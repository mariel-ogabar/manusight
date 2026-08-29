<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Removes leftover journal_staff rows with role = 'reviewer'.
     *
     * Reviewers are no longer roster-scoped (see Journal::reviewerRoster()
     * removal and EditorController::getReviewerRecommendations(), which
     * now pulls from every reviewer in the app instead of the journal's
     * roster) — role='reviewer' is no longer in JournalStaff::ROLES and
     * nothing queries these rows anymore. This is pure data hygiene, not
     * a functional fix: the rows were already inert.
     */
    public function up(): void
    {
        DB::table('journal_staff')
            ->where('role', 'reviewer')
            ->delete();
    }

    /**
     * Reverse the migrations.
     *
     * Rows deleted by up() can't be reconstructed here (their original
     * invited_by/timestamps aren't preserved) — this down() is a no-op by
     * design, same as any other destructive data-cleanup migration. If
     * you need those rows back, restore from a database backup taken
     * before this migration ran.
     */
    public function down(): void
    {
        // Intentionally left blank — see docblock above.
    }
};