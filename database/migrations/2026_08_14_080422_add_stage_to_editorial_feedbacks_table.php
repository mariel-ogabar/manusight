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
        Schema::table('editorial_feedbacks', function (Blueprint $table) {
            $table->string('stage')->nullable()->after('manuscript_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('editorial_feedbacks', function (Blueprint $table) {
            $table->dropColumn('stage');
        });
    }
};
