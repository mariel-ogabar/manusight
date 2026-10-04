<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StageSchedule extends Model
{
    /**
     * Scheduled stages in workflow order. twg_endorsement and
     * final_editorial_decision are deliberately absent — they are gaps
     * between stages, not scheduled stages.
     */
    public const STAGES = [
        'initial_assessment' => 1,
        'peer_review'        => 2,
        'revision'           => 3,
        'production'         => 4,
        'publication'        => 5,
    ];

    protected $fillable = [
        'manuscript_id',
        'stage',
        'position',
        'ml_estimated_duration',
        'previous_ml_estimated_duration',
        'manual_adjusted_duration',
        'scheduled_duration',
        'scheduled_start_date',
        'scheduled_end_date',
        'actual_start_date',
        'actual_end_date',
        'actual_duration',
        'is_locked',
        'is_skipped',
        'is_manually_adjusted',
        'ml_update_pending',
        'status',
        'status_changed_at',
        'original_scheduled_end_date',
        'original_scheduled_duration',
    ];

    protected function casts(): array
    {
        return [
            'position'                       => 'integer',
            'ml_estimated_duration'          => 'decimal:2',
            'previous_ml_estimated_duration' => 'decimal:2',
            'manual_adjusted_duration'       => 'integer',
            'scheduled_duration'             => 'integer',
            'scheduled_start_date'           => 'date',
            'scheduled_end_date'             => 'date',
            'actual_start_date'              => 'date',
            'actual_end_date'                => 'date',
            'actual_duration'                => 'decimal:2',
            'is_locked'                      => 'boolean',
            'is_skipped'                     => 'boolean',
            'is_manually_adjusted'           => 'boolean',
            'ml_update_pending'              => 'boolean',
            'status_changed_at'              => 'datetime',
            'original_scheduled_end_date'    => 'date',
            'original_scheduled_duration'    => 'integer',
        ];
    }

    public function manuscript(): BelongsTo
    {
        return $this->belongsTo(Manuscript::class);
    }

    /** A stage is complete once it has an actual end date. */
    public function isCompleted(): bool
    {
        return $this->actual_end_date !== null;
    }
}
