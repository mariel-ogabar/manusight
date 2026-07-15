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
        'is_active'
    ];
}
