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
        'assigned_issue_typesetter_id',
        'layout_approved_at',
        'layout_approved_by',
    ];

    protected $casts = [
        'published_at' => 'date',
        'layout_approved_at' => 'datetime',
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

    public function issueTypesetter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_issue_typesetter_id');
    }

    public function layoutApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'layout_approved_by');
    }

    public function files(): HasMany
    {
        return $this->hasMany(ManuscriptFile::class);
    }

    // Mirrors Manuscript::getLatestFile() — the combined issue file
    // (cover, TOC, merged pagination) is stored as a ManuscriptFile row
    // with file_type = 'combined_issue' and manuscript_id null.
    public function combinedFile()
    {
        return $this->files()->where('file_type', 'combined_issue')->latest('version')->first();
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isLayoutInProgress(): bool
    {
        return $this->status === 'layout_in_progress';
    }

    public function isReadyToPublish(): bool
    {
        return $this->status === 'ready_to_publish';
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