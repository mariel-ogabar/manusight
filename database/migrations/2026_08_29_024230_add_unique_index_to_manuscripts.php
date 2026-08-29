<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * `doi` is nullable until a manuscript is actually published, but once
     * set it must be globally unique — it's a permanent, citable identifier.
     * App-level `unique:manuscripts,doi` validation in the Publish action is
     * not enough on its own since two publish requests could race; this is
     * the real guarantee. MySQL allows multiple NULLs under a unique index,
     * so unpublished manuscripts (doi = null) are unaffected.
     */
    public function up(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->unique('doi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropUnique(['doi']);
        });
    }
};