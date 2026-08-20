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
        Schema::table('manuscripts', function (Blueprint $table) {
            // Tracks the copyeditor's progress within the
            // "Copyediting Review" production stage.
            // awaiting_copyeditor -> in_review -> pending_author ->
            // author_responded -> approved -> completed
            // (returned_to_twg loops back to awaiting_copyeditor)
            $table->string('copyediting_substage')->nullable()->after('production_stage');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropColumn('copyediting_substage');
        });
    }
};
