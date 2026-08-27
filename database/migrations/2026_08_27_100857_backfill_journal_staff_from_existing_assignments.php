<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Seeds journal_staff from assignments that already existed before
     * the roster feature (and the roster-narrowing of the editor/reviewer
     * pickers) shipped. Without this, a journal with active manuscript
     * assignments made before the roster existed would show an empty
     * roster, and the now-roster-scoped pickers
     * (EicDashboardController::assignEditor, EditorController's reviewer
     * picker) would have nothing to offer for re-assignment even though
     * someone is already doing the work.
     *
     * invited_by is left NULL for every row this creates — that's the
     * documented meaning of the nullable invited_by column (see
     * create_journal_staff_table migration): "backfilled/legacy rows...
     * don't need a synthetic actor." That also makes down() safe: only
     * rows this migration created are guaranteed to have invited_by NULL,
     * since every real add-to-roster action always sets invited_by to the
     * acting EIC/PD's user id.
     */
    public function up(): void
    {
        // Editors: one row per manuscript.journal_id + assigned_editor_id.
        $editorAssignments = DB::table('manuscripts')
            ->whereNotNull('assigned_editor_id')
            ->whereNotNull('journal_id')
            ->select('journal_id', 'assigned_editor_id')
            ->distinct()
            ->get();

        $editorRows = $editorAssignments->map(fn ($row) => [
            'journal_id' => $row->journal_id,
            'user_id' => $row->assigned_editor_id,
            'role' => 'editor',
            'invited_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ])->all();

        if (! empty($editorRows)) {
            DB::table('journal_staff')->insertOrIgnore($editorRows);
        }

        // Reviewers: one row per manuscript.journal_id + reviewer_id,
        // joined through manuscript_reviewer since the reviewer id lives
        // on that pivot table, not on manuscripts itself.
        $reviewerAssignments = DB::table('manuscript_reviewer')
            ->join('manuscripts', 'manuscripts.id', '=', 'manuscript_reviewer.manuscript_id')
            ->whereNotNull('manuscripts.journal_id')
            ->select('manuscripts.journal_id', 'manuscript_reviewer.reviewer_id')
            ->distinct()
            ->get();

        $reviewerRows = $reviewerAssignments->map(fn ($row) => [
            'journal_id' => $row->journal_id,
            'user_id' => $row->reviewer_id,
            'role' => 'reviewer',
            'invited_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ])->all();

        if (! empty($reviewerRows)) {
            DB::table('journal_staff')->insertOrIgnore($reviewerRows);
        }
    }

    /**
     * Reverse the migrations.
     *
     * Only removes rows this migration could have created — anything
     * with invited_by NULL and role editor/reviewer. A manually-added
     * roster entry always has invited_by set (the acting user), so this
     * won't touch real roster additions made through the app.
     */
    public function down(): void
    {
        DB::table('journal_staff')
            ->whereNull('invited_by')
            ->whereIn('role', ['editor', 'reviewer'])
            ->delete();
    }
};