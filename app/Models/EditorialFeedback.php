<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EditorialFeedback extends Model
{
    use HasFactory;
    protected $table = 'editorial_feedbacks';
    protected $guarded = [];

    protected $fillable = [
        'manuscript_id',
        'user_id',
        'role_type',
        'stage',
        'remarks',
        'file_path',
        'pdf_preview_path',
        'recommendation',
        'deadline',
        'round',
        'include_annotations',
    ];

    public function manuscript()
    {
        return $this->belongsTo(Manuscript::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}