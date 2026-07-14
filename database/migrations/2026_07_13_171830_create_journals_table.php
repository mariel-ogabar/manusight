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
        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('abbreviation');
            $table->string('acronym');
            $table->string('online_issn')->nullable();
            $table->string('print_issn')->nullable();
            $table->string('cover_image_path')->nullable();
            $table->text('description');
            $table->string('ref_prefix');
            $table->string('ref_year');
            $table->integer('ref_digits');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journals');
    }
};
