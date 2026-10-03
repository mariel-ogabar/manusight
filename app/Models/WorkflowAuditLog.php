<?php

namespace App\Models;

use App\Enums\AuditEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only audit trail of every monitored workflow event. Rows are
 * inserted and never updated, so there is no updated_at.
 */
class WorkflowAuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'manuscript_id',
        'stage',
        'event_type',
        'previous_value',
        'new_value',
        'performed_by',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'previous_value' => 'json',
            'new_value'      => 'json',
            'created_at'     => 'datetime',
        ];
    }

    public function event(): ?AuditEvent
    {
        return AuditEvent::tryFrom((string) $this->event_type);
    }

    public function manuscript(): BelongsTo
    {
        return $this->belongsTo(Manuscript::class);
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
