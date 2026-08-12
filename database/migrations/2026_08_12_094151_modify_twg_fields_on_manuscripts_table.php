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
        Schema::table('manuscripts', function (Blueprint $table) {
            // Dead column — nothing in the shipped journal-level assignment
            // flow ever writes to this. Drop it instead of resurrecting it.
            $table->dropConstrainedForeignId('assigned_twg_id');
    
            // Per-manuscript TWG sub-roles, assigned during Stage 1
            $table->foreignId('assigned_copyeditor_id')->nullable()->after('production_stage')
                ->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_typesetter_id')->nullable()->after('assigned_copyeditor_id')
                ->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_proofreader_id')->nullable()->after('assigned_typesetter_id')
                ->constrained('users')->nullOnDelete();
        });
    }
    
    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_copyeditor_id');
            $table->dropConstrainedForeignId('assigned_typesetter_id');
            $table->dropConstrainedForeignId('assigned_proofreader_id');
            $table->foreignId('assigned_twg_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

};
