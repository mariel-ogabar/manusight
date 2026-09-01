<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Structured acknowledgement text (funding sources, contributors,
     * institutional support, etc.) — previously only capturable inside
     * the uploaded manuscript file itself, with no way to surface it as
     * metadata. Optional and nullable: unlike ai_declaration, nothing
     * requires every submission to have one.
     */
    public function up(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->text('acknowledgement')->nullable()->after('ai_declaration');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropColumn('acknowledgement');
        });
    }
};
