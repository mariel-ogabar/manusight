<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publication_issues', function (Blueprint $table) {
            $table->foreignId('assigned_issue_typesetter_id')
                ->nullable()
                ->after('created_by')
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('layout_approved_at')->nullable()->after('assigned_issue_typesetter_id');
            $table->foreignId('layout_approved_by')
                ->nullable()
                ->after('layout_approved_at')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('publication_issues', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_issue_typesetter_id');
            $table->dropConstrainedForeignId('layout_approved_by');
            $table->dropColumn('layout_approved_at');
        });
    }
};