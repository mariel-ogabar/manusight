<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ManuscriptKeyword extends Model
{
    protected $guarded = [];
    
    public $timestamps = false;
    protected $fillable = [
        'manuscript_id', 
        'keyword'
        ];

}
