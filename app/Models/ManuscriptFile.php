<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ManuscriptFile extends Model
{
    protected $fillable = [
        'manuscript_id', 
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

    public function annotations(): HasMany
    {
        return $this->hasMany(ManuscriptAnnotation::class);
    }
}
