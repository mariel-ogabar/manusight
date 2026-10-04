<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Alert lifecycle is per recipient: one alert can be unread for the EIC,
        // acknowledged by the editor and resolved for the author.
        Schema::create('schedule_alert_recipients', function (Blueprint $table) {
            $table->id();

            $table->foreignId('alert_id')
                ->constrained('schedule_alerts')
                ->onDelete('cascade');

            $table->foreignId('user_id')
                ->constrained()
                ->onDelete('cascade');

            // Role the user was alerted in (author, reviewer, editor, eic,
            // twg_coordinator, publication_director). Kept as text so the row
            // stays meaningful if the user's roles change later.
            $table->string('role', 32)->nullable();

            // AlertState value: unread, read, acknowledged, resolved.
            $table->string('state', 16)->default('unread');

            $table->timestamp('notified_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('resolved_at')->nullable();

            $table->timestamps();

            $table->unique(['alert_id', 'user_id']);
            $table->index(['user_id', 'state']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_alert_recipients');
    }
};
