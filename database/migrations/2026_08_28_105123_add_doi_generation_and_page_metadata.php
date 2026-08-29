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
        // DOI auto-generation config, mirroring the existing ref_prefix /
        // ref_year / ref_digits pattern used for reference_no. Scoped per
        // journal for now — flag if this should instead be a single counter
        // shared across all journals under the same publisher.
        Schema::table('journals', function (Blueprint $table) {
            $table->string('doi_prefix')->nullable()->after('ref_digits');   // e.g. "10.66206/eduheart"
            $table->string('doi_year')->nullable()->after('doi_prefix');     // e.g. "2026"
            $table->integer('doi_start_number')->nullable()->after('doi_year');
        });

        // Starting page (position within the published issue) and the
        // actual publish date — distinct from page_count (article length)
        // and ref_year (submission-cycle label), respectively.
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->integer('starting_page')->nullable()->after('issue_number');
            $table->date('published_at')->nullable()->after('starting_page');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            $table->dropColumn(['doi_prefix', 'doi_year', 'doi_start_number']);
        });

        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropColumn(['starting_page', 'published_at']);
        });
    }
};