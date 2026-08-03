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
        Schema::create('editorial_feedbacks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manuscript_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained(); // Sino ang nagbigay (EIC, Reviewer, o TWG)
            $table->string('role_type'); // 'eic', 'reviewer', 'twg'
            $table->text('remarks')->nullable(); // Mga komento o change requests
            $table->string('file_path')->nullable(); // Opsyonal na feedback file (tulad ng red-lined doc)
            $table->string('recommendation')->nullable(); // Hal: 'approve', 'revision', 'reject'
            $table->timestamp('deadline')->nullable(); // Takdang petsa kung kinakailangan
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('editorial_feedbacks');
    }
};
