<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MlPrediction extends Model
{
    /**
     * Bump this whenever rf1_initial_assessment.pkl is retrained on a
     * different feature set (e.g. once completeness_flag is added), so
     * old and new predictions are never silently compared as if they
     * came from the same model. See create_ml_predictions_table migration.
     */
    public const RF1_MODEL_VERSION = 'rf1_v1';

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