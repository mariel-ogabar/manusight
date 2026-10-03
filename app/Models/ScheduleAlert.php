<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleAlert extends Model
{
    public const TYPE_OVERDUE      = 'overdue';
    public const TYPE_AT_RISK      = 'at_risk';
    public const TYPE_LATE_START   = 'late_start';
    public const TYPE_RUNNING_LONG = 'running_long';

    protected $fillable = [
        'manuscript_id',
        'stage',
        'type',
        'message',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function manuscript(): BelongsTo
    {
        return $this->belongsTo(Manuscript::class);
    }

    public function scopeUnresolved(Builder $query): Builder
    {
        return $query->whereNull('resolved_at');
    }
}
