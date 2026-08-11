<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->foreignId('assigned_twg_id')->nullable()->after('assigned_editor_id')
                ->constrained('users')->nullOnDelete();
            $table->string('production_stage')->nullable()->after('stage');
        });
    }

    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_twg_id');
            $table->dropColumn('production_stage');
        });
    }
};