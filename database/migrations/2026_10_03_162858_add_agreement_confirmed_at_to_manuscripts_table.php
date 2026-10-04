<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            // When the author confirmed the Author Agreement (a sub-step of
            // initial_assessment). Null for manuscripts that predate this column;
            // they are NOT backfilled because no real timestamp exists.
            $table->timestamp('agreement_confirmed_at')->nullable()->after('license');
        });
    }

    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropColumn('agreement_confirmed_at');
        });
    }
};
