<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleChangeRequest extends Model
{
    public const STATUS_PENDING  = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_DECLINED = 'declined';

    public const TYPE_DURATION  = 'duration';
    public const TYPE_EXTENSION = 'extension';

    protected $fillable = [
        'manuscript_id',
        'stage',
        'type',
        'requested_by',
        'requested_by_role',
        'proposed_duration',
        'extension_days',
        'previous_end_date',
        'new_end_date',
        'reason',
        'status',
        'decided_by',
        'decided_at',
        'decision_note',
    ];

    protected function casts(): array
    {
        return [
            'proposed_duration' => 'integer',
            'extension_days'    => 'integer',
            'previous_end_date' => 'date',
            'new_end_date'      => 'date',
            'decided_at'        => 'datetime',
        ];
    }

    /**
     * Stages this user may ask the EIC to change. The EIC is not listed:
     * the EIC edits the schedule directly.
     *   editor               assigned to the manuscript -> peer_review, revision
     *   twg_coordinator      coordinator of its journal -> production
     *   publication_director (not journal-scoped)       -> publication
     */
    public static function stagesRequestableBy(User $user, Manuscript $manuscript): array
    {
        $stages = [];

        if ($user->hasRole('editor') && (int) $manuscript->assigned_editor_id === (int) $user->id) {
            array_push($stages, 'peer_review', 'revision');
        }
        if ($user->hasRole('twg_coordinator') && (int) $manuscript->journal?->twg_coordinator_id === (int) $user->id) {
            $stages[] = 'production';
        }
        if ($user->hasRole('publication_director')) {
            $stages[] = 'publication';
        }

        return array_values(array_unique($stages));
    }

    public function manuscript(): BelongsTo
    {
        return $this->belongsTo(Manuscript::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }
}
