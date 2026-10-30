<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * UC28 Withdraw Manuscript. Withdrawn is a status on top of the workflow
 * stage (the stage is kept so the audit log shows where it was withdrawn).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->enum('status', ['Active', 'Withdrawn'])->default('Active')->after('stage');
            $table->dateTime('withdrawn_at')->nullable();
            $table->foreignId('withdrawn_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('withdrawal_reason')->nullable();
            $table->boolean('exclude_from_ml')->default(false);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropConstrainedForeignId('withdrawn_by');
            $table->dropColumn(['status', 'withdrawn_at', 'withdrawal_reason', 'exclude_from_ml']);
        });
    }
};
