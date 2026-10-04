<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MlEstimateHistory extends Model
{
    protected $table = 'ml_estimate_history';

    public $timestamps = false;

    protected $fillable = [
        'manuscript_id',
        'stage',
        'model_version',
        'estimated_days',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'estimated_days' => 'decimal:2',
            'recorded_at'    => 'datetime',
        ];
    }

    public function manuscript(): BelongsTo
    {
        return $this->belongsTo(Manuscript::class);
    }
}
