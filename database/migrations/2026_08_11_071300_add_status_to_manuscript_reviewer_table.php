<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manuscript_reviewer', function (Blueprint $table) {
            if (!Schema::hasColumn('manuscript_reviewer', 'status')) {
                $table->string('status')->default('invited')->after('reviewer_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('manuscript_reviewer', function (Blueprint $table) {
            if (Schema::hasColumn('manuscript_reviewer', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};