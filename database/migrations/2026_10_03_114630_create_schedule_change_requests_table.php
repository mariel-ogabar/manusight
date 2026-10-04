<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_change_requests', function (Blueprint $table) {
            $table->id();

            $table->foreignId('manuscript_id')
                ->constrained()
                ->onDelete('cascade');

            $table->string('stage');

            $table->foreignId('requested_by')
                ->constrained('users');

            $table->unsignedSmallInteger('proposed_duration');
            $table->string('reason'); // required

            // pending, approved, declined
            $table->string('status')->default('pending');

            $table->foreignId('decided_by')
                ->nullable()
                ->constrained('users');
            $table->timestamp('decided_at')->nullable();
            $table->string('decision_note')->nullable();

            $table->timestamps();

            // "One pending request per stage" is enforced in the request
            // controller: a partial unique index isn't portable across the
            // MySQL (Azure) and SQLite (tests) databases this app uses.
            $table->index(['manuscript_id', 'stage', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_change_requests');
    }
};
