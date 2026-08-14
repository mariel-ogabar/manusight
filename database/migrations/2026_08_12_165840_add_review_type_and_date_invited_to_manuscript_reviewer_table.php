<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manuscript_reviewer', function (Blueprint $table) {
            if (!Schema::hasColumn('manuscript_reviewer', 'review_type')) {
                $table->string('review_type')->nullable()->after('status');
            }
            if (!Schema::hasColumn('manuscript_reviewer', 'date_invited')) {
                $table->timestamp('date_invited')->nullable()->after('review_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('manuscript_reviewer', function (Blueprint $table) {
            $table->dropColumn(['review_type', 'date_invited']);
        });
    }
};