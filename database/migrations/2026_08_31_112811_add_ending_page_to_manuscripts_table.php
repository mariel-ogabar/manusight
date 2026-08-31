<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Companion to `starting_page` (see add_doi_generation_and_page_metadata),
     * set by the Publication Director at the same time as starting_page so a
     * manuscript's page range is fully known at publish time instead of only
     * being inferrable from the next manuscript's starting_page.
     */
    public function up(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->integer('ending_page')->nullable()->after('starting_page');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropColumn('ending_page');
        });
    }
};
