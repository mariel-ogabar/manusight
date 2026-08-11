<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ManuscriptAnnotation extends Model
{
    protected $fillable = [

        'manuscript_id',
        'manuscript_file_id',
        'user_id',
        'selected_text',
        'comment',
        'page_number',
        'rects',
        'x',
        'y',
        'width',
        'height',
    ];

    protected $casts = [
        'rects' => 'array',
        'page_number' => 'integer',
        'x' => 'float',
        'y' => 'float',
        'width' => 'float',
        'height' => 'float',
    ];

    public function manuscript()
    {
        return $this->belongsTo(Manuscript::class);
    }

    public function manuscriptFile()
    {
        return $this->belongsTo(ManuscriptFile::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

}