<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * License/copyright the author selects for their manuscript (e.g. a
     * CC BY variant). Nullable by design: existing manuscripts — including
     * already-published ones — simply have no license on record until one
     * is set, rather than needing a backfill migration.
     */
    public function up(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->string('license')->nullable()->after('doi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropColumn('license');
        });
    }
};