<?php

namespace App\Models;

use App\Enums\AlertState;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One person's copy of an alert and where it is in their own lifecycle. */
class ScheduleAlertRecipient extends Model
{
    protected $fillable = [
        'alert_id',
        'user_id',
        'role',
        'state',
        'notified_at',
        'read_at',
        'acknowledged_at',
        'resolved_at',
    ];

    protected $attributes = [
        'state' => 'unread',
    ];

    protected function casts(): array
    {
        return [
            'state'           => AlertState::class,
            'notified_at'     => 'datetime',
            'read_at'         => 'datetime',
            'acknowledged_at' => 'datetime',
            'resolved_at'     => 'datetime',
        ];
    }

    public function alert(): BelongsTo
    {
        return $this->belongsTo(ScheduleAlert::class, 'alert_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('state', '!=', AlertState::RESOLVED->value);
    }
}
