<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Free-text rather than a yes/no flag, so authors can describe how AI
     * was used (or state that it wasn't) in their own words — matching
     * the phrasing style already seen on the sample published article.
     * Nullable so existing manuscripts submitted before this field
     * existed don't break anywhere that reads it.
     */
    public function up(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->text('ai_declaration')->nullable()->after('abstract');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropColumn('ai_declaration');
        });
    }
};
