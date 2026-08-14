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
        Schema::table('reviewer_profiles', function (Blueprint $table) {
            $table->integer('max_papers')->default(3)->after('subject'); // Custom max paper limit
            $table->string('availability')->default('Available')->after('max_papers'); // Available or Not Available
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reviewer_profiles', function (Blueprint $table) {
            $table->dropColumn(['max_papers', 'availability']);
        });
    }
};
