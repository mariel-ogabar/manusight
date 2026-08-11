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
        Schema::table('manuscript_annotations', function (Blueprint $table) {
            $table->foreignId('manuscript_file_id')
                ->nullable()
                ->after('manuscript_id')
                ->constrained('manuscript_files')
                ->cascadeOnDelete();

            if (!Schema::hasColumn('manuscript_annotations', 'rects')) {
                $table->json('rects')->nullable()->after('page_number');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('manuscript_annotations', function (Blueprint $table) {
            $table->dropForeign(['manuscript_file_id']);
            $table->dropColumn('manuscript_file_id');
            if (Schema::hasColumn('manuscript_annotations', 'rects')) {
                $table->dropColumn('rects');
            }
        });
    }
};
