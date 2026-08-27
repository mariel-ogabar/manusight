<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\ManuscriptAnnotation;

class Manuscript extends Model
{
    protected $fillable = [
        'user_id',
        'journal_id',
        'reference_no',
        'title',
        'subtitle',
        'abstract',
        'page_count',
        'stage',
        'assigned_editor_id',
        'production_stage',
        'copyediting_substage',
        'typesetting_substage',
        'final_proof_substage',
        'assigned_copyeditor_id',
        'assigned_typesetter_id',
        'current_round'
    ];

    public function journal()
    {
        return $this->belongsTo(Journal::class);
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

    public function publicationIssues(): BelongsToMany
    {
        return $this->belongsToMany(PublicationIssue::class, 'publication_issue_manuscript')
            ->withPivot('order');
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
}