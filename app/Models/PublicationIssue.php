<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PublicationIssue extends Model
{
    protected $fillable = [
        'journal_id',
        'volume',
        'issue_number',
        'title',
        'stage',
        'compiled_file_path',
        'final_proof_path',
        'publish_date',
        'is_locked',
        'is_published',
        'created_by',
    ];

    protected $casts = [
        'publish_date' => 'date',
        'is_locked' => 'boolean',
        'is_published' => 'boolean',
    ];

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    /**
     * Manuscripts curated into this issue, in table-of-contents order.
     * Order is set by the EIC during Draft Preparation via the pivot's
     * `order` column.
     */
    public function manuscripts(): BelongsToMany
    {
        return $this->belongsToMany(Manuscript::class, 'publication_issue_manuscript')
            ->withPivot('order')
            ->orderBy('publication_issue_manuscript.order');
    }

    /**
     * The EIC (or PD, acting on the EIC's behalf) who set up this issue.
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Publication-stage sub-states. All three assume stage === 'publication';
     * callers should check that separately if it isn't already implied by
     * context (e.g. a query already scoped to the Publication stage).
     */
    public function isPending(): bool
    {
        return $this->stage === 'publication' && !$this->is_locked && !$this->is_published;
    }

    public function isLocked(): bool
    {
        return $this->is_locked && !$this->is_published;
    }

    public function isLive(): bool
    {
        return $this->is_published;
    }
}