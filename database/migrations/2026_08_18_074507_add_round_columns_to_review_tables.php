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
        // Idagdag ang current_round sa manuscripts table
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->integer('current_round')->default(1)->after('stage');
        });

        // Idagdag ang round sa pivot table ng manuscript_reviewer
        Schema::table('manuscript_reviewer', function (Blueprint $table) {
            $table->integer('round')->default(1)->after('reviewer_id');
        });

        // Idagdag ang round sa reviews table
        Schema::table('reviews', function (Blueprint $table) {
            $table->integer('round')->default(1)->after('manuscript_id');
        });

        // Idagdag ang round sa editorial_feedbacks table
        Schema::table('editorial_feedbacks', function (Blueprint $table) {
            $table->integer('round')->default(1)->after('stage');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropColumn('current_round');
        });

        Schema::table('manuscript_reviewer', function (Blueprint $table) {
            $table->dropColumn('round');
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn('round');
        });

        Schema::table('editorial_feedbacks', function (Blueprint $table) {
            $table->dropColumn('round');
        });
    }
};