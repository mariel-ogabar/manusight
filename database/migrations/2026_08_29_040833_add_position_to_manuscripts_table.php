<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * `position` orders a manuscript within the PublicationIssue it's been
     * attached to (PD sets this via PublicationIssueController::attachManuscript()).
     * Null until attached. publish() reads manuscripts for an issue ordered
     * by this column to compute each one's sequential `starting_page`.
     */
    public function up(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->unsignedInteger('position')->nullable()->after('publication_issue_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropColumn('position');
        });
    }
};