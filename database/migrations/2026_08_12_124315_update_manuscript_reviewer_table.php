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
       Schema::table('manuscript_reviewer', function (Blueprint $table) {
            // Siguraduhing sakop ang tamang reviewer foreign key kung kinakailangan
            if (!Schema::hasColumn('manuscript_reviewer', 'response_due_date')) {
                $table->date('response_due_date')->nullable();
            }
            if (!Schema::hasColumn('manuscript_reviewer', 'review_due_date')) {
                $table->date('review_due_date')->nullable();
            }
            if (!Schema::hasColumn('manuscript_reviewer', 'completed_at')) {
                $table->timestamp('completed_at')->nullable();
            }

            if (Schema::hasColumn('manuscript_reviewer', 'created_at') || Schema::hasColumn('manuscript_reviewer', 'updated_at')) {
                $table->dropTimestamps();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('manuscript_reviewer', function (Blueprint $table) {
            $table->dropColumn(['response_due_date', 'review_due_date', 'completed_at']);
            $table->timestamps();
        });
    }
};
