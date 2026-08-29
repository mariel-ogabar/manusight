<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalStaff extends Model
{
    /**
     * Roster roles currently supported. Kept here (rather than a DB enum)
     * so validation and UI options share one source of truth.
     *
     * Reviewer was removed from the roster: reviewers are no longer
     * scoped per journal. Existing role='reviewer' rows may still exist
     * in the DB from before that change; they're simply never queried
     * anymore.
     */
    public const ROLES = ['editor', 'twg_member'];

    protected $fillable = [
        'journal_id',
        'user_id',
        'role',
        'invited_by',
    ];

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The user (EIC or Publication Director) who added this roster entry.
     */
    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }
}