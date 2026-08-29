<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Publication metadata the TWG Coordinator fills in when generating the
     * Final Proof. These are permanent, citable identifiers once published,
     * so they get their own structured fields instead of living only inside
     * the uploaded final_proof PDF.
     */
    public function up(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->string('doi')->nullable()->after('page_count');
            $table->string('volume')->nullable()->after('doi');
            $table->string('issue_number')->nullable()->after('volume');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropColumn(['doi', 'volume', 'issue_number']);
        });
    }
};