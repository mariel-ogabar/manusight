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
    public const RF1_MODEL_VERSION = 'rf1_v2';

    /**
     * Placeholder model_version for the RF-2 row created at
     * EicDashboardController::assignEditor(), before the early-estimate
     * ML call exists. Overwritten with whatever model_version the /predict
     * response actually returns once predictPeerReviewEarly() is wired up
     * (see MlPredictionService::predictInitialAssessment() for the pattern).
     * Also doubles as the "initial/early" half of the naming convention
     * that distinguishes RF-2's two prediction points purely via this
     * column — see RF2_RECALC_MODEL_VERSION.
     */
    public const RF2_EARLY_MODEL_VERSION = 'rf2_v1_early';

    /**
     * model_version written once the recalculation point (triggered from
     * EditorController::assignReviewers()) overwrites the row. Distinct
     * from RF2_EARLY_MODEL_VERSION so the single peer_review row's current
     * model_version always tells you which prediction point produced it.
     */
    public const RF2_RECALC_MODEL_VERSION = 'rf2_v1_recalc';

    /**
     * Placeholder model_version for the RF-3 early row created at
     * ManuscriptController::store(), a speculative estimate made before
     * it's even known whether the manuscript will ever enter Revision.
     * Overwritten with whatever model_version the ML API actually
     * returns once predictRevisionEarly() responds successfully — same
     * fallback role RF2_EARLY_MODEL_VERSION plays for RF-2.
     */
    public const RF3_EARLY_MODEL_VERSION = 'rf3_v1_early';

    /**
     * model_version written once the recalculation point (triggered from
     * EicDashboardController::submitFinalDecision() on minor_revision or
     * major_revision) overwrites the row. Distinct from
     * RF3_EARLY_MODEL_VERSION so the single revision row's current
     * model_version always tells you which prediction point produced it.
     */
    public const RF3_RECALC_MODEL_VERSION = 'rf3_v1_recalc';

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