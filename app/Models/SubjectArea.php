<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubjectArea extends Model
{
    protected $fillable = ['name'];

    // Relasyon sa Journals (Many-to-Many)
    public function journals()
    {
        return $this->belongsToMany(Journal::class, 'journal_subject_area');
    }

    // Relasyon sa Reviewers / Users (Many-to-Many)
    public function reviewers()
    {
        return $this->belongsToMany(User::class, 'reviewer_subject_area', 'subject_area_id', 'user_id');
    }
}
