<?php

namespace App\Models;

use App\Enums\AlertType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleAlert extends Model
{
    // Kept for backward compatibility; AlertType is the source of truth (PHP 8.2+).
    public const TYPE_OVERDUE      = AlertType::OVERDUE->value;
    public const TYPE_AT_RISK      = AlertType::AT_RISK->value;
    public const TYPE_LATE_START   = AlertType::LATE_START->value;
    public const TYPE_RUNNING_LONG = AlertType::RUNNING_LONG->value;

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
