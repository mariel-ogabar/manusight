<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Seeds journal_staff (role = twg_member) from TWG assignments that
     * already existed before Twg\TwgController::show() and
     * Twg\PublicationIssueLayoutController::index() became roster-scoped
     * (narrowed from "every twg_member in the app" to
     * Journal::twgMemberRoster()). Same rationale as
     * backfill_journal_staff_from_existing_assignments: without this, a
     * journal with an already-assigned Copyeditor, Typesetter, or issue
     * Typesetter would show an empty TWG roster, and the now-scoped
     * pickers would have nothing to offer for re-assignment even though
     * someone is already doing the work.
     *
     * invited_by is left NULL for every row this creates — same
     * documented meaning as the editor/reviewer backfill: "backfilled/
     * legacy rows... don't need a synthetic actor." That also makes
     * down() safe: only rows this migration created are guaranteed to
     * have invited_by NULL, since every real add-to-roster action always
     * sets invited_by to the acting EIC/PD/Coordinator's user id.
     */
    public function up(): void
    {
        // Copyeditors: one row per manuscript.journal_id + assigned_copyeditor_id.
        $copyeditorAssignments = DB::table('manuscripts')
            ->whereNotNull('assigned_copyeditor_id')
            ->whereNotNull('journal_id')
            ->select('journal_id', 'assigned_copyeditor_id as user_id')
            ->distinct()
            ->get();

        // Typesetters: one row per manuscript.journal_id + assigned_typesetter_id.
        $typesetterAssignments = DB::table('manuscripts')
            ->whereNotNull('assigned_typesetter_id')
            ->whereNotNull('journal_id')
            ->select('journal_id', 'assigned_typesetter_id as user_id')
            ->distinct()
            ->get();

        // Issue-level Typesetters: one row per publication_issues.journal_id
        // + assigned_issue_typesetter_id.
        $issueTypesetterAssignments = DB::table('publication_issues')
            ->whereNotNull('assigned_issue_typesetter_id')
            ->whereNotNull('journal_id')
            ->select('journal_id', 'assigned_issue_typesetter_id as user_id')
            ->distinct()
            ->get();

        $twgMemberRows = $copyeditorAssignments
            ->concat($typesetterAssignments)
            ->concat($issueTypesetterAssignments)
            ->unique(fn ($row) => $row->journal_id.'-'.$row->user_id)
            ->map(fn ($row) => [
                'journal_id' => $row->journal_id,
                'user_id' => $row->user_id,
                'role' => 'twg_member',
                'invited_by' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ])->all();

        if (! empty($twgMemberRows)) {
            DB::table('journal_staff')->insertOrIgnore($twgMemberRows);
        }
    }

    /**
     * Reverse the migrations.
     *
     * Only removes rows this migration could have created — anything with
     * invited_by NULL and role twg_member. A manually-added roster entry
     * always has invited_by set (the acting user), so this won't touch
     * real roster additions made through the app.
     */
    public function down(): void
    {
        DB::table('journal_staff')
            ->whereNull('invited_by')
            ->where('role', 'twg_member')
            ->delete();
    }
};
