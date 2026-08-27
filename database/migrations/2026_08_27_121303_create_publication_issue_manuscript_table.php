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
        Schema::create('publication_issue_manuscript', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_issue_id')->constrained()->onDelete('cascade');
            $table->foreignId('manuscript_id')->constrained()->onDelete('cascade');

            // Position within the issue's table of contents. Set/edited by
            // the EIC while curating Draft Preparation; drives the order
            // PublicationIssue::manuscripts() returns them in.
            $table->unsignedInteger('order')->default(0);

            $table->timestamps();

            // A manuscript can only appear once within a given issue.
            // Explicit short name — the auto-generated one exceeds MySQL's
            // 64-char identifier limit.
            $table->unique(['publication_issue_id', 'manuscript_id'], 'pub_issue_manuscript_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('publication_issue_manuscript');
    }
};