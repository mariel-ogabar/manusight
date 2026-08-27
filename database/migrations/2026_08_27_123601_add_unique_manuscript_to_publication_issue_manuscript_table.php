<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('publication_issue_manuscript', function (Blueprint $table) {
            // A manuscript belongs to at most one issue, full stop — not
            // just at most once *per* issue (the pair-unique constraint
            // added in the create migration). Enforced here, at the DB
            // level, rather than relying solely on
            // Journal::eligibleManuscriptsForIssue() filtering the picker,
            // since that filter can be bypassed (stale form resubmit,
            // a second tab open, a future admin tool posting directly to
            // syncManuscripts()).
            $table->unique('manuscript_id', 'pub_issue_manuscript_manuscript_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('publication_issue_manuscript', function (Blueprint $table) {
            $table->dropUnique('pub_issue_manuscript_manuscript_unique');
        });
    }
};