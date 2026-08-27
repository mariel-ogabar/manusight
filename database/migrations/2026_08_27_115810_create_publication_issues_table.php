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
        Schema::create('publication_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained()->onDelete('cascade');

            // Identifies this issue within its journal, e.g. Volume 3, No. 2.
            $table->unsignedInteger('volume');
            $table->unsignedInteger('issue_number');
            $table->string('title')->nullable();

            // The 4 workflow stages from the plan. 'publication' is further
            // broken down by is_locked/is_published below rather than more
            // enum values, since PD needs to move freely between
            // pending -> locked -> (back to pending) -> locked -> live
            // without that being modeled as separate top-level stages.
            $table->enum('stage', [
                'draft_preparation',
                'layout_compilation',
                'issue_proofreading',
                'publication',
            ])->default('draft_preparation');

            // Layout Compilation: TWG's merged/formatted output.
            $table->string('compiled_file_path')->nullable();

            // Issue Proofreading: EIC's final reviewed file before release.
            $table->string('final_proof_path')->nullable();

            // Publication stage sub-state. publish_date is intentionally
            // independent of is_locked/is_published — PD can set or edit it
            // at any time while stage = 'publication', regardless of lock
            // state. is_locked freezes EIC/TWG from further changes and can
            // be toggled back off by PD as long as is_published is still
            // false. is_published is treated as one-directional for now;
            // there is no unpublish() action in this pass.
            $table->date('publish_date')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->boolean('is_published')->default(false);

            // The EIC (or PD, if they created it on the EIC's behalf) who
            // set up this issue.
            $table->foreignId('created_by')->constrained('users');

            $table->timestamps();

            // One Volume/Issue No. combination per journal.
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