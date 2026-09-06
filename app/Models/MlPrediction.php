<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MlPrediction extends Model
{
    protected $fillable = [
        'manuscript_id',
        'stage',
        'model_version',
        'input_features',
        'predicted_days',
        'actual_days',
        'predicted_at',
    ];

    protected function casts(): array
    {
        return [
            'input_features' => 'array',
            'predicted_days'  => 'decimal:2',
            'actual_days'     => 'decimal:2',
            'predicted_at'    => 'datetime',
        ];
    }

    public function manuscript(): BelongsTo
    {
        return $this->belongsTo(Manuscript::class);
    }
}