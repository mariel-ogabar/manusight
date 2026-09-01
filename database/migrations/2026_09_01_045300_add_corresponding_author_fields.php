<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A manuscript needs exactly one corresponding author on record for
     * reprints/correspondence — previously there was no way to designate
     * one at all. The primary submitting author (a User, not a row in
     * co_authors) is corresponding by default, matching the common case;
     * `primary_author_is_corresponding` is flipped to false only when the
     * author explicitly designates a co-author instead. Both flags live
     * alongside their respective author records rather than as a single
     * pointer column, mirroring how this codebase already keeps
     * denormalized state next to what it describes (see volume/issue_number
     * on manuscripts).
     */
    public function up(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->boolean('primary_author_is_corresponding')->default(true)->after('user_id');
        });

        Schema::table('co_authors', function (Blueprint $table) {
            $table->boolean('is_corresponding')->default(false)->after('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropColumn('primary_author_is_corresponding');
        });

        Schema::table('co_authors', function (Blueprint $table) {
            $table->dropColumn('is_corresponding');
        });
    }
};
