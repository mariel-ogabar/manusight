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
        // Core Manuscript Record
        Schema::create('manuscripts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->text('abstract');
            $table->integer('page_count');
            $table->string('stage')->default('submission'); // submission, editorial_assessment, peer_review, revision, copyediting, production, publication
            $table->timestamps();
        });

        // Versioned Files
        Schema::create('manuscript_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manuscript_id')->constrained()->onDelete('cascade');
            $table->string('file_path');
            $table->string('file_type'); // 'manuscript', 'cover_letter', 'supplementary', 'revision'
            $table->integer('version')->default(1);
            $table->timestamps();
        });

        // Dynamic Keywords
        Schema::create('manuscript_keywords', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manuscript_id')->constrained()->onDelete('cascade');
            $table->string('keyword');
        });

        // Dynamic Co-Authors
        Schema::create('co_authors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manuscript_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('email');
            $table->string('affiliation');
            $table->string('role')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('manuscript_submission_tables');
    }
};
