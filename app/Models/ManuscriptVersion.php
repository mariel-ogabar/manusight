<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ManuscriptVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'manuscript_id',
        'user_id',
        'content',
        'version_label',
        'change_summary',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function manuscript()
    {
        return $this->belongsTo(Manuscript::class);
    }
}