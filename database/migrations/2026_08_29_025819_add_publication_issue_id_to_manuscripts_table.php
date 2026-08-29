<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Links a manuscript to the PublicationIssue it's been scheduled into.
     * Nullable — most manuscripts sit at `ready_for_publication` with no
     * issue yet. `volume` / `issue_number` (added in an earlier migration)
     * stay as-is on this table as a denormalized copy, synced from the
     * issue at attach/publish time, so nothing already reading
     * `$manuscript->volume` / `$manuscript->issue_number` breaks.
     */
    public function up(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->foreignId('publication_issue_id')->nullable()->after('issue_number')
                ->constrained('publication_issues')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('publication_issue_id');
        });
    }
};