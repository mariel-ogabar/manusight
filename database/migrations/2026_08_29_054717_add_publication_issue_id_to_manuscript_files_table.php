<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manuscript_files', function (Blueprint $table) {
            $table->foreignId('publication_issue_id')
                ->nullable()
                ->after('manuscript_id')
                ->constrained()
                ->cascadeOnDelete();
        });

        Schema::table('manuscript_files', function (Blueprint $table) {
            $table->foreignId('manuscript_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('manuscript_files', function (Blueprint $table) {
            $table->dropConstrainedForeignId('publication_issue_id');
        });

        Schema::table('manuscript_files', function (Blueprint $table) {
            $table->foreignId('manuscript_id')->nullable(false)->change();
        });
    }
};