<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PublicationIssue extends Model
{
    protected $fillable = [
        'journal_id',
        'volume',
        'issue_number',
        'status',
        'published_at',
        'created_by',
    ];

    protected $casts = [
        'published_at' => 'date',
    ];

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function manuscripts(): HasMany
    {
        // Ordered by the PD-controlled `position` column so publish() can
        // walk them in sequence for starting_page computation, and so
        // index()/attachManuscript() views show them in the same order.
        return $this->hasMany(Manuscript::class)->orderBy('position');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function label(): string
    {
        return "Vol. {$this->volume}, No. {$this->issue_number}";
    }
}