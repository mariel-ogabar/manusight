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
            // Tracks the typesetter's progress within the
            // "Typesetting & Layout Review" production stage.
            // Mirrors copyediting_substage, but with no Author leg —
            // layout/typesetting is a TWG-internal review only:
            // awaiting_typesetter -> in_review -> approved -> completed
            // (returned_to_twg loops back to awaiting_typesetter)
            $table->string('typesetting_substage')->nullable()->after('copyediting_substage');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropColumn('typesetting_substage');
        });
    }
};
