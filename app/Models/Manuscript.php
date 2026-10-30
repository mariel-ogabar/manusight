<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\ManuscriptAnnotation;
use App\Models\ManuscriptVersion;

class Manuscript extends Model
{
    protected $fillable = [
        'user_id',
        'primary_author_is_corresponding',
        'journal_id',
        'reference_no',
        'title',
        'subtitle',
        'abstract',
        'ai_declaration',
        'acknowledgement',
        'subject_area_id',
        'page_count',
        'doi',
        'license',
        'agreement_confirmed_at',
        'volume',
        'issue_number',
        'starting_page',
        'ending_page',
        'published_at',
        'stage',
        'status',
        'withdrawn_at',
        'withdrawn_by',
        'withdrawal_reason',
        'exclude_from_ml',
        'assigned_editor_id',
        'production_stage',
        'copyediting_substage',
        'typesetting_substage',
        'final_proof_substage',
        'assigned_copyeditor_id',
        'assigned_typesetter_id',
        'assigned_proofreader_id',
        'current_round',
        'publication_issue_id',
        'position',
        'predicted_initial_assessment_days',
        'actual_initial_assessment_days',
        'initial_assessment_completed_at',
        'reviewer_assigned_at',
        'peer_review_started_at',
        'peer_review_completed_at',
        'actual_peer_review_days',
        'revision_started_at',
        'revision_completed_at',
        'actual_revision_days',
        'production_started_at',
        'production_completed_at',
        'publication_started_at',
        'publication_completed_at',
    ];

    protected $appends = ['editor_reviewer_coordination_days'];


    protected function casts(): array
    {
        return [
            'primary_author_is_corresponding' => 'boolean',
            'withdrawn_at'                    => 'datetime',
            'exclude_from_ml'                 => 'boolean',
            'agreement_confirmed_at'          => 'datetime',
            'initial_assessment_completed_at' => 'datetime',
            'reviewer_assigned_at'            => 'datetime',
            'peer_review_started_at'          => 'datetime',
            'peer_review_completed_at'        => 'datetime',
            'actual_peer_review_days'         => 'decimal:2',
            'revision_started_at'             => 'datetime',
            'revision_completed_at'           => 'datetime',
            'actual_revision_days'            => 'decimal:2',
            'production_started_at'           => 'datetime',
            'production_completed_at'         => 'datetime',
            'publication_started_at'          => 'datetime',
            'publication_completed_at'        => 'datetime',
        ];
    }

    protected function editorReviewerCoordinationDays(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->initial_assessment_completed_at || ! $this->reviewer_assigned_at) {
                return null;
            }

            return round(
                $this->initial_assessment_completed_at->diffInDays($this->reviewer_assigned_at, true),
                2
            );
        });
    }

    public function journal()
    {
        return $this->belongsTo(Journal::class);
    }

    public function publicationIssue(): BelongsTo
    {
        return $this->belongsTo(PublicationIssue::class);
    }

    public function subjectArea()
    {
        return $this->belongsTo(SubjectArea::class);
    }
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(ManuscriptFile::class);
    }

    public function keywords(): HasMany
    {
        return $this->hasMany(ManuscriptKeyword::class);
    }

    public function coAuthors(): HasMany
    {
        return $this->hasMany(CoAuthor::class);
    }

    public function getLatestFile(string $type)
    {
        return $this->files()->where('file_type', $type)->latest('version')->first();
    }

    public function selectedFiles()
    {
        return $this->belongsToMany(ManuscriptFile::class, 'manuscript_selected_files', 'manuscript_id', 'file_id');
    }

    public function feedbacks()
    {
        return $this->hasMany(EditorialFeedback::class);
    }

        public function mlPredictions(): HasMany
    {
        return $this->hasMany(MlPrediction::class);
    }

    public function stageSchedules(): HasMany
    {
        return $this->hasMany(StageSchedule::class)->orderBy('position');
    }

    public function scheduleAdjustments(): HasMany
    {
        return $this->hasMany(ScheduleAdjustment::class);
    }

    public function mlEstimateHistory(): HasMany
    {
        return $this->hasMany(MlEstimateHistory::class);
    }

    public function scheduleAlerts(): HasMany
    {
        return $this->hasMany(ScheduleAlert::class);
    }

    public function workflowAuditLogs(): HasMany
    {
        return $this->hasMany(WorkflowAuditLog::class);
    }

    public function scheduleChangeRequests(): HasMany
    {
        return $this->hasMany(ScheduleChangeRequest::class);
    }


    public function annotations()
    {
        return $this->hasMany(ManuscriptAnnotation::class);
    }

    public function assignedEditor()
    {
        return $this->belongsTo(User::class, 'assigned_editor_id');
    }

    public function assignedCopyeditor()  
    { 
        return $this->belongsTo(User::class, 'assigned_copyeditor_id'); 
    }
    
    public function assignedTypesetter()  
    { 
        return $this->belongsTo(User::class, 'assigned_typesetter_id'); 
    }

    public function assignedProofreader()
    {
        return $this->belongsTo(User::class, 'assigned_proofreader_id');
    }

    // --- Withdrawal (UC28) ---------------------------------------------------

    public function isWithdrawn(): bool
    {
        return $this->status === 'Withdrawn';
    }

    /** An author may withdraw until the manuscript reaches Production. */
    public function canBeWithdrawn(): bool
    {
        $stage = is_object($this->stage) ? $this->stage->value : $this->stage;

        return ! $this->isWithdrawn()
            && ! in_array($stage, ['production', 'publication'], true);
    }

    public function scopeNotWithdrawn($query)
    {
        return $query->where($this->getTable() . '.status', '!=', 'Withdrawn');
    }

    public function withdrawnBy()
    {
        return $this->belongsTo(User::class, 'withdrawn_by');
    }

    public function reviewers()
    {
        return $this->belongsToMany(User::class, 'manuscript_reviewer', 'manuscript_id', 'reviewer_id')
                    ->withPivot('status', 'review_type', 'date_invited', 'response_due_date', 'review_due_date', 'response_date');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(ManuscriptIssue::class);
    }

    public function reviews()
    {
        return $this->hasMany(\App\Models\Review::class, 'manuscript_id');
    }
    public function versions(): HasMany
    {
        return $this->hasMany(ManuscriptVersion::class)->latest();
    }

    /**
     * A citable reference string for this manuscript — author(s), title,
     * journal, volume(issue), page range, year, and DOI, in that order.
     * Purely computed/presentation logic: nothing here is stored, since
     * every piece already lives on the manuscript, its author, its
     * co-authors, or its journal. Only meaningful once published (or at
     * least once starting_page/ending_page are set), but works with
     * whatever's available — missing pieces are simply omitted rather
     * than shown as blanks or placeholders.
     */
    public function getCitationAttribute(): string
    {
        $authorNames = collect([
            $this->user
                ? trim("{$this->user->last_name}, {$this->user->first_name}")
                : null,
        ])
            ->merge($this->coAuthors->pluck('name'))
            ->filter()
            ->implode(', ');

        $pages = $this->starting_page
            ? ($this->ending_page ? "{$this->starting_page}–{$this->ending_page}" : (string) $this->starting_page)
            : null;

        $issueLabel = $this->volume
            ? "Vol. {$this->volume}" . ($this->issue_number ? ", No. {$this->issue_number}" : '')
            : null;

        $year = $this->published_at
            ? \Carbon\Carbon::parse($this->published_at)->format('Y')
            : null;

        $parts = array_filter([
            $authorNames ?: null,
            $this->title ? "\"{$this->title}\"" : null,
            $this->journal?->title,
            $issueLabel,
            $pages ? "pp. {$pages}" : null,
            $year,
            $this->doi ? "https://doi.org/{$this->doi}" : null,
        ]);

        return implode('. ', $parts) . '.';
    }
}