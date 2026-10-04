<?php

namespace App\Models;

use App\Enums\AlertType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        'priority',
        'escalation_level',
        'last_escalated_at',
        'dedupe_key',
        'action_url',
        'meta',
        'resolution_type',
        'resolved_by',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at'       => 'datetime',
            'last_escalated_at' => 'datetime',
            'escalation_level'  => 'integer',
            'meta'              => 'array',
        ];
    }

    public function manuscript(): BelongsTo
    {
        return $this->belongsTo(Manuscript::class);
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(ScheduleAlertRecipient::class, 'alert_id');
    }

    /**
     * Close the alert and release its dedupe key so the same condition can
     * raise a new alert if it returns. $type is 'auto' (condition cleared) or 'manual'.
     */
    public function markResolved(string $type = 'auto', ?int $resolvedBy = null): bool
    {
        return $this->update([
            'resolved_at'     => now(),
            'resolution_type' => $type,
            'resolved_by'     => $resolvedBy,
            'dedupe_key'      => null,
        ]);
    }

    public function scopeUnresolved(Builder $query): Builder
    {
        return $query->whereNull('resolved_at');
    }
}
