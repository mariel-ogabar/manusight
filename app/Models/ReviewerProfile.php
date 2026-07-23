<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewerProfile extends Model
{
    protected $fillable = [
        'user_id',
        'contact_number',
        'orcid',
        'address',
        'subject',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}