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
            // Tracks progress within the "Final Proof Generation"
            // production stage. Mirrors copyediting_substage /
            // typesetting_substage, with an Author leg (they get one
            // pass on the generated proof) but no Copyeditor/Typesetter
            // equivalent — the Coordinator is the only TWG-side actor:
            //
            // proof_generated -> pending_author_review
            //   -> author_approved -> completed (advances production_stage)
            //   -> needs_correction (loops back to proof_generated once
            //      the Coordinator re-uploads a corrected proof)
            $table->string('final_proof_substage')->nullable()->after('typesetting_substage');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropColumn('final_proof_substage');
        });
    }
};
