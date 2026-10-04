<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            // Production (RF-4) start/end. Until now production
            // actual_days was measured from manuscripts.created_at, which
            // includes every earlier stage. These columns give the stage
            // its own clock. All nullable: existing rows are NOT backfilled
            // here (that changes RF-4 training targets and needs an
            // explicit decision — see timeline:backfill).
            $table->timestamp('production_started_at')
                ->nullable()
                ->after('actual_revision_days');

            $table->timestamp('production_completed_at')
                ->nullable()
                ->after('production_started_at');

            // Publication (RF-5) start/end. Previously measured against
            // updated_at, which moves on any save.
            $table->timestamp('publication_started_at')
                ->nullable()
                ->after('production_completed_at');

            $table->timestamp('publication_completed_at')
                ->nullable()
                ->after('publication_started_at');
        });
    }

    public function down(): void
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropColumn([
                'production_started_at',
                'production_completed_at',
                'publication_started_at',
                'publication_completed_at',
            ]);
        });
    }
};
