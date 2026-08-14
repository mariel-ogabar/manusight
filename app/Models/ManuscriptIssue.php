<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
 
class ManuscriptIssue extends Model
{
    protected $fillable = [
        'manuscript_id', 'raised_by', 'stage', 'title',
        'description', 'priority', 'status', 'resolved_at',
    ];
 
    protected $casts = ['resolved_at' => 'datetime'];
 
    public function manuscript() { return $this->belongsTo(Manuscript::class); }
    public function raisedBy()   { return $this->belongsTo(User::class, 'raised_by'); }
}

