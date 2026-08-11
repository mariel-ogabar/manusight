<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            $table->foreignId('eic_id')->nullable()->after('description')
                ->constrained('users')->nullOnDelete();
            $table->foreignId('twg_coordinator_id')->nullable()->after('eic_id')
                ->constrained('users')->nullOnDelete();
        });
    }
 
    public function down(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('eic_id');
            $table->dropConstrainedForeignId('twg_coordinator_id');
        });
    }
};
 
