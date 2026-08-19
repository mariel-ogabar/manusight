<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manuscript_files', function (Blueprint $table) {
            // Default 1 para sa mga lumang files (Round 1)
            $table->integer('round_assigned')->default(1)->after('is_selected');
        });
    }

    public function down(): void
    {
        Schema::table('manuscript_files', function (Blueprint $table) {
            $table->dropColumn('round_assigned');
        });
    }
};
