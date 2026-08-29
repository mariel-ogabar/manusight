<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A PublicationIssue is the Publication Director's release unit — a
     * volume/issue number for one journal that a batch of manuscripts gets
     * scheduled into and published together. This is deliberately a
     * separate model/table from `manuscript_issues` (the TWG bug-ticket
     * "Issue" used in twg.issues.* routes) — same English word, unrelated
     * concept, hence the distinct `publication_issues` table name to avoid
     * confusion between the two.
     */
    public function up(): void
    {
        Schema::create('publication_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained()->cascadeOnDelete();
            $table->string('volume');
            $table->string('issue_number');
            // draft: PD is still assembling / reordering manuscripts into it.
            // published: publish() has run — DOIs assigned, stage flipped,
            // and the issue is locked (no further attach/reorder).
            $table->string('status')->default('draft');
            $table->date('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // One journal can't have two issues sharing the same
            // volume/issue number label.
            $table->unique(['journal_id', 'volume', 'issue_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('publication_issues');
    }
};