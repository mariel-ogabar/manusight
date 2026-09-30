<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HistoricalBaseline extends Model
{
    protected $fillable = [
        'stage',
        'mean_days',
        'median_days',
        'sample_size',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'mean_days'     => 'decimal:4',
            'median_days'   => 'decimal:4',
            'sample_size'   => 'integer',
            'calculated_at' => 'datetime',
        ];
    }
}