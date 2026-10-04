<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only audit trail. Rows are inserted and never updated, so there
 * is no updated_at column.
 */
class ScheduleAdjustment extends Model
{
    public const UPDATED_AT = null;

    public const ACTION_MANUAL_ADJUST    = 'manual_adjust';
    public const ACTION_APPLY_ML         = 'apply_ml';
    public const ACTION_KEEP_SCHEDULE    = 'keep_schedule';
    public const ACTION_LOCK             = 'lock';
    public const ACTION_UNLOCK           = 'unlock';
    public const ACTION_CASCADE_SHIFT    = 'cascade_shift';
    public const ACTION_REQUEST_APPROVED = 'request_approved';

    protected $fillable = [
        'manuscript_id',
        'stage',
        'user_id',
        'action',
        'previous_duration',
        'new_duration',
        'previous_start',
        'previous_end',
        'new_start',
        'new_end',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'previous_duration' => 'integer',
            'new_duration'      => 'integer',
            'previous_start'    => 'date',
            'previous_end'      => 'date',
            'new_start'         => 'date',
            'new_end'           => 'date',
            'created_at'        => 'datetime',
        ];
    }

    public function manuscript(): BelongsTo
    {
        return $this->belongsTo(Manuscript::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
