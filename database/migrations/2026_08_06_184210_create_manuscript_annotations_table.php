<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manuscript_annotations', function (Blueprint $table) {

            $table->id();

            $table->foreignId('manuscript_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->text('selected_text');
            $table->text('comment');
            $table->integer('page_number');
            $table->float('x');
            $table->float('y');
            $table->float('width');
            $table->float('height');
            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manuscript_annotations');
    }
};
