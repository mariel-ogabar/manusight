<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ManuscriptFile extends Model
{
    protected $fillable = [
        'manuscript_id', 
        'publication_issue_id',
        'file_path', 
        'file_type', 
        'pdf_preview_path',
        'original_name',
        'version',
        'round_assigned'
        ];

    public function manuscript()
    {
        return $this->belongsTo(Manuscript::class);
    }

    // Combined issue files (file_type = 'combined_issue') belong to a
    // PublicationIssue instead of a Manuscript — manuscript_id is null
    // on those rows. See add_publication_issue_id_to_manuscript_files_table.
    public function publicationIssue()
    {
        return $this->belongsTo(PublicationIssue::class);
    }

    public function annotations(): HasMany
    {
        return $this->hasMany(ManuscriptAnnotation::class);
    }
}