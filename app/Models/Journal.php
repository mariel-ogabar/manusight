<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Journal extends Model
{
    protected $fillable = [
        'title',
        'abbreviation',
        'acronym',
        'online_issn',
        'print_issn',
        'cover_image_path',
        'description',
        'ref_prefix',
        'ref_year',
        'ref_start_number',
        'ref_digits',
        'is_active',
        'eic_id',
        'twg_coordinator_id',
        'terms_and_publication_agreement',
        'reviewer_guidelines'
    ];

    public function manuscripts()
    {
        return $this->hasMany(\App\Models\Manuscript::class);
    }
    public function eic()
    {
        return $this->belongsTo(User::class, 'eic_id');
    }
 
    public function twgCoordinator()
    {
        return $this->belongsTo(User::class, 'twg_coordinator_id');
    }
}
