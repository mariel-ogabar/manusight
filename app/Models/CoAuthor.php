<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CoAuthor extends Model
{
    protected $guarded = [];
    
    public $timestamps = false;
    protected $fillable = [
        'manuscript_id',
        'name',
        'email', 
        'affiliation',
        'role',
        'is_corresponding'
    ];

    protected function casts(): array
    {
        return [
            'is_corresponding' => 'boolean',
        ];
    }
}
