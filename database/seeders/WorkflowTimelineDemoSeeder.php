<?php

namespace Database\Seeders;

use App\Models\Manuscript;
use App\Models\MlEstimateHistory;
use App\Models\MlPrediction;
use App\Models\ScheduleAdjustment;
use App\Models\ScheduleAlert;
use App\Models\StageSchedule;
use App\Services\Alerts\AlertService;
use App\Services\MlPredictionService;
use App\Services\Monitoring\StageMonitor;
use App\Services\TimelineScheduler;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Gives the 19 manuscripts created by WorkflowDemoSeeder a full timeline, so the
 * "Timeline Estimation" modal is complete for every one of them.
 *
 *   php artisan db:seed --class=WorkflowTimelineDemoSeeder
 *
 * WorkflowDemoSeeder only creates the manuscripts (files, feedback, reviewers). It
 * writes no ml_predictions and no stage_schedules, so their modal had no ML estimates,
 * no scheduled dates and no actual durations. This seeder adds, per manuscript:
 *
 *   - five ml_predictions rows (one per stage) with a predicted_days value, and
 *     actual_days for every stage that has finished;
 *   - the five stage_schedules rows, replayed through the real TimelineScheduler hooks
 *     (initialize / markStarted / markCompleted / skipStage), so scheduled dates cascade
 *     exactly the way they do for a manuscript stepped through the workflow by hand;
 *   - the stage timestamps on the manuscript itself (peer_review_started_at, ...), the same
 *     columns TimelineBackfill reads;
 *   - a backdated created_at, so "Submitted", "Actual Elapsed" and the stage dates agree.
 *
 * How far each manuscript has progressed matches the stage WorkflowDemoSeeder put it in
 * (see profiles()). Day numbers are relative to the submission date and the submission
 * is dated relative to today, so every in-progress stage is still live whenever this runs.
 *
 * ML estimates: when the FastAPI ML service is configured (services.ml_service.url) and answers
 * /health, each stage's estimate comes from the real early models, fired once per manuscript
 * through MlPredictionService (the same predict*Early() calls ManuscriptController::store()
 * makes at submission). If the service is not configured or not reachable, or a single call
 * leaves predicted_days empty, the hard-coded demo estimate (ESTIMATES / the profile's 'est')
 * is used and the row is tagged 'demo_v1'. Works the same locally and on a deployed app:
 *
 *   php artisan db:seed --class=WorkflowTimelineDemoSeeder --force
 *
 * Safe to re-run: it rebuilds the timeline of these manuscripts from scratch (dates are
 * relative to today, so a refresh keeps them current) and touches nothing else. Nobody is
 * emailed. Run it after WorkflowDemoSeeder; DatabaseSeeder already does.
 */
class WorkflowTimelineDemoSeeder extends Seeder
{
    /** Stage name => profile key, in workflow order. */
    private const STEPS = [
        'initial_assessment' => 'ia',
        'peer_review'        => 'pr',
        'revision'           => 'rev',
        'production'         => 'prod',
        'publication'        => 'pub',
    ];

    /**
     * Fallback ML estimates (used when the ML service is unavailable) in StageSchedule::STAGES order:
     * initial assessment, peer review, revision, production, publication.
     */
    private const ESTIMATES = [3, 14, 7, 21, 5];

    public function run(TimelineScheduler $scheduler, StageMonitor $monitor, AlertService $alerts, MlPredictionService $ml): void
    {
        $profiles   = $this->profiles();
        $manuscripts = Manuscript::whereIn('title', array_keys($profiles))->get()->keyBy('title');

        if ($manuscripts->isEmpty()) {
            $this->command?->warn('WorkflowTimelineDemoSeeder: no WorkflowDemoSeeder manuscripts found. Run WorkflowDemoSeeder first.');

            return;
        }

        // Workflow hooks raise alerts while the data is built; keep every one of them silent.
        // The replay also relies on dates cascading from each completed stage, so it always
        // uses the automatic layout. The EIC can still edit every stage afterwards.
        $previousNotify = config('timeline.notify');
        $previousMode   = config('timeline.scheduling_mode');
        config(['timeline.notify' => false, 'timeline.scheduling_mode' => 'auto']);

        $useMl = $this->mlServiceAvailable();
        $this->command?->info($useMl
            ? 'WorkflowTimelineDemoSeeder: ML service reachable, firing the early models once per manuscript.'
            : 'WorkflowTimelineDemoSeeder: ML service not configured or unreachable, using the demo estimates.');

        $built = [];
        $fromMl = 0;

        try {
            foreach ($profiles as $title => $profile) {
                if ($manuscript = $manuscripts->get($title)) {
                    $fromMl += $this->build($scheduler, $manuscript, $profile, $useMl ? $ml : null);
                    $built[] = $manuscript;
                }
            }

            foreach ($built as $manuscript) {
                $monitor->refresh($manuscript->fresh(), null, false);
            }

            $alerts->adoptPending();
        } finally {
            config(['timeline.notify' => $previousNotify, 'timeline.scheduling_mode' => $previousMode]);
        }

        $missing = count($profiles) - count($built);
        $this->command?->info('WorkflowTimelineDemoSeeder: timelines built for ' . count($built) . ' manuscripts'
            . ($missing > 0 ? " ({$missing} expected demo manuscripts not found)." : '.'));
        $this->command?->info("WorkflowTimelineDemoSeeder: {$fromMl} of " . (count($built) * count(self::STEPS)) . ' stage estimates came from the ML service.');
    }

    /**
     * True when the ML service is configured and answers /health. Checked once up front so an
     * offline service costs one short timeout, not one per prediction call.
     */
    private function mlServiceAvailable(): bool
    {
        $url = rtrim((string) config('services.ml_service.url'), '/');

        if ($url === '') {
            return false;
        }

        try {
            return Http::timeout(max(5, (int) config('services.ml_service.timeout', 3)))->get($url . '/health')->successful();
        } catch (Throwable $e) {
            Log::warning('WorkflowTimelineDemoSeeder: ML service /health check failed, using demo estimates.', ['error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * One entry per WorkflowDemoSeeder manuscript, keyed by title.
     *
     *   age  days since submission (the submission date is today minus this)
     *   ia / pr / rev / prod / pub
     *        [start day, end day] relative to submission; end = null means the stage is
     *        running; 'skip' means the stage will not happen; absent means not reached yet
     *   est  optional fallback ML estimates (same order as ESTIMATES) for variance variety;
     *        only used when the ML service is unavailable
     *
     * Running stages stay inside their scheduled duration so these manuscripts do not
     * pile up in the Overdue / At Risk tiles. A stage that is waiting on somebody (no editor
     * yet, TWG has not endorsed) still shows as awaiting / blocked, because it is.
     *
     * @return array<string, array<string, mixed>>
     */
    private function profiles(): array
    {
        return [
            // 1. Fresh submission, EIC has not assessed it.
            'Machine Learning Approaches for Early Crop Disease Detection' => [
                'age' => 2, 'ia' => [0, null],
            ],
            // 2. EIC approved, the author has not confirmed the agreement.
            'A Requirements Engineering Framework for Academic Publishing Systems' => [
                'age' => 4, 'ia' => [0, 2],
            ],
            // 3. Sent back for revision at initial assessment.
            'Load Balancing Strategies for Multi-VLAN Enterprise Networks' => [
                'age' => 3, 'ia' => [0, null], 'est' => [8, 14, 7, 21, 5],
            ],
            // 4. Peer review stage reached, no editor assigned yet.
            'Cosine Similarity Based Reviewer Recommendation for Editorial Systems' => [
                'age' => 8, 'ia' => [0, 2], 'pr' => [3, null],
            ],
            // 5. Editor assigned, no reviewers invited yet.
            'Random Forest Regression for Editorial Timeline Estimation' => [
                'age' => 10, 'ia' => [0, 3], 'pr' => [4, null],
            ],
            // 6. Peer review in progress.
            'A Two-Column Layout Pattern for Multi-Stage Editorial Workflow Views' => [
                'age' => 6, 'ia' => [0, 2], 'pr' => [3, null], 'est' => [3, 18, 7, 21, 5],
            ],
            // 7. Both reviews in, editor recommendation pending.
            'Scoping TWG Endorsement Inputs and Outputs Within the EIC Workflow' => [
                'age' => 24, 'ia' => [0, 2], 'pr' => [3, 19],
            ],
            // 8. Editor recommended, EIC final decision pending.
            'Role-Based Dashboards for Copyeditor and Typesetter Sub-Roles' => [
                'age' => 28, 'ia' => [0, 3], 'pr' => [4, 22], 'est' => [3, 18, 7, 21, 5],
            ],
            // 9. Rejected after peer review: revision never happens.
            'A Comparative Study of Single Role_id vs Spatie Permission Architectures' => [
                'age' => 35, 'ia' => [0, 2], 'pr' => [3, 24], 'rev' => 'skip',
            ],
            // 10. Accepted, waiting for TWG endorsement.
            'Static Routing and HSRP Failover for Multi-Building Campus Networks' => [
                'age' => 40, 'ia' => [0, 2], 'pr' => [3, 20], 'rev' => 'skip',
            ],
            // 11. Endorsed, TWG roles not assigned yet (production just opened).
            'Scraping and Normalizing Manuscript Data from Live OJS Installations' => [
                'age' => 26, 'ia' => [0, 2], 'pr' => [3, 15], 'rev' => 'skip', 'prod' => [18, null],
            ],
            // 12. Copyediting review.
            'Weighted Scoring for Reviewer Expertise, Availability, and Workload' => [
                'age' => 30, 'ia' => [0, 3], 'pr' => [4, 19], 'rev' => 'skip', 'prod' => [22, null],
            ],
            // 13. Typesetting and layout review.
            'Rasterizing Manuscript Pages for In-Browser Annotation' => [
                'age' => 34, 'ia' => [0, 2], 'pr' => [3, 19], 'rev' => 'skip', 'prod' => [22, null],
            ],
            // 14. Final proof generation.
            'Azure DevOps Boards Configuration for a Three-Layer Capstone Monorepo' => [
                'age' => 34, 'ia' => [0, 2], 'pr' => [3, 20], 'rev' => 'skip', 'prod' => [26, null],
            ],
            // 15. Final proof done, in the publication stage.
            'UML Use Case and Activity Diagrams for a Seven-Actor Manuscript Lifecycle' => [
                'age' => 46, 'ia' => [0, 2], 'pr' => [3, 20], 'rev' => 'skip', 'prod' => [24, 42], 'pub' => [44, null],
                'est' => [3, 14, 7, 21, 10],
            ],
            // 16. Published 5 days ago: every stage finished.
            'Digital Health Records and Teleconsultation Adoption in Rural Health Units' => [
                'age' => 60, 'ia' => [0, 2], 'pr' => [3, 19], 'rev' => 'skip', 'prod' => [22, 50], 'pub' => [51, 55],
                'est' => [3, 14, 7, 24, 4],
            ],
            // 17. Round 1 revision submitted by the author, awaiting the editor.
            'Evaluating Blended Learning Pedagogies in Higher Technical Education' => [
                'age' => 36, 'ia' => [0, 2], 'pr' => [3, 22], 'rev' => [25, 33], 'est' => [3, 18, 14, 21, 5],
            ],
            // 18. Round 2 peer review in progress (revision already done).
            'Philosophical Perspectives on Digital Authorship in Southeast Asian Contemporary Art' => [
                'age' => 52, 'ia' => [0, 3], 'pr' => [4, 21], 'rev' => [22, 34], 'est' => [4, 16, 10, 21, 5],
            ],
            // 19. TWG sent it back once, then re-accepted; still waiting for endorsement.
            'Duplicate-Submission Detection Using TF-IDF Similarity Thresholds' => [
                'age' => 30, 'ia' => [0, 2], 'pr' => [3, 16], 'rev' => 'skip',
            ],
        ];
    }

    // ------------------------------------------------------------------

    private function build(TimelineScheduler $scheduler, Manuscript $manuscript, array $profile, ?MlPredictionService $ml): int
    {
        $this->reset($manuscript);

        $submitted = CarbonImmutable::today()->subDays($profile['age'])->setTime(9, 0);
        $day       = fn (int $n) => $submitted->addDays($n);
        $estimates = $profile['est'] ?? self::ESTIMATES;

        // Submission date first: the modal's "Submitted" / "Actual Elapsed" read created_at.
        DB::table('manuscripts')->where('id', $manuscript->id)
            ->update(['created_at' => $submitted, 'updated_at' => now()]);
        $manuscript->refresh();

        // ml_predictions must exist before initialize(): the schedule copies its estimates from them.
        // Returns the final predicted_days per stage (model output, or the demo fallback).
        [$predicted, $fromMl] = $this->predictions($manuscript, $profile, $estimates, $day, $ml);

        $scheduler->initialize($manuscript, $submitted);

        $timestamps = [];

        foreach (self::STEPS as $stage => $key) {
            $step = $profile[$key] ?? null;

            if ($step === 'skip') {
                $scheduler->skipStage($manuscript, $stage, true);

                continue;
            }

            if (! is_array($step)) {
                continue;
            }

            [$start, $end] = $step;

            $scheduler->markStarted($manuscript, $stage, $day($start));
            $timestamps += $this->startedColumns($key, $day($start));

            if ($end !== null) {
                $scheduler->markCompleted($manuscript, $stage, $day($end), $this->inclusiveDays($start, $end));
                $timestamps += $this->completedColumns($key, $day($end), $this->inclusiveDays($start, $end));
            }
        }

        $manuscript->forceFill($timestamps + $this->predictedColumns($predicted))->saveQuietly();

        return $fromMl;
    }

    /** Wipe the timeline of one manuscript so a re-run rebuilds it against today's date. */
    private function reset(Manuscript $manuscript): void
    {
        StageSchedule::where('manuscript_id', $manuscript->id)->delete();
        ScheduleAdjustment::where('manuscript_id', $manuscript->id)->delete();
        ScheduleAlert::where('manuscript_id', $manuscript->id)->delete(); // recipients cascade
        MlEstimateHistory::where('manuscript_id', $manuscript->id)->delete();
        MlPrediction::where('manuscript_id', $manuscript->id)->delete();
    }

    /**
     * Creates the five ml_predictions rows the way ManuscriptController::store() does (placeholder
     * row, then one predict*Early() call) and returns [predicted_days per stage in STAGES order,
     * number of stages that came from the ML service]. With no service, or when a call leaves
     * predicted_days empty, the demo estimate is written and tagged demo_v1.
     *
     * @return array{0: array<int, float>, 1: int}
     */
    private function predictions(Manuscript $manuscript, array $profile, array $estimates, callable $day, ?MlPredictionService $ml): array
    {
        $manuscript->loadMissing('subjectArea');

        $early = [
            'initial_assessment' => [MlPrediction::RF1_MODEL_VERSION, 'predictInitialAssessment'],
            'peer_review'        => [MlPrediction::RF2_EARLY_MODEL_VERSION, 'predictPeerReviewEarly'],
            'revision'           => [MlPrediction::RF3_EARLY_MODEL_VERSION, 'predictRevisionEarly'],
            'production'         => ['rf4_early_v1', 'predictProductionEarly'],
            'publication'        => ['rf5_early_v1', 'predictPublicationEarly'],
        ];

        $predicted = [];
        $fromMl    = 0;

        foreach (array_keys(StageSchedule::STAGES) as $i => $stage) {
            $step        = $profile[self::STEPS[$stage]] ?? null;
            $done        = is_array($step) && $step[1] !== null;
            $predictedAt = $day(is_array($step) ? $step[0] : 0);

            [$placeholderVersion, $method] = $early[$stage];

            $prediction = MlPrediction::create([
                'manuscript_id'  => $manuscript->id,
                'stage'          => $stage,
                'model_version'  => $ml ? $placeholderVersion : 'demo_v1',
                'input_features' => $ml
                    ? $this->featuresFor($stage, $manuscript)
                    : ['source' => 'WorkflowTimelineDemoSeeder'],
                'predicted_days' => $ml ? null : $estimates[$i],
                'actual_days'    => $done ? $this->inclusiveDays($step[0], $step[1]) : null,
                'predicted_at'   => $predictedAt,
            ]);

            if ($ml) {
                // Fired once, on a fresh row. Fails safe: on any error predicted_days stays null.
                $ml->{$method}($prediction);
                $prediction->refresh();

                if ($prediction->predicted_days !== null) {
                    $fromMl++;

                    // The service stamps predicted_at = now(); put the submission-relative date back.
                    // Builder update on purpose: no model events, so no extra history entry.
                    MlPrediction::whereKey($prediction->id)->update(['predicted_at' => $predictedAt]);
                } else {
                    $prediction->forceFill([
                        'model_version'  => 'demo_v1',
                        'input_features' => ['source' => 'WorkflowTimelineDemoSeeder'],
                        'predicted_days' => $estimates[$i],
                    ])->saveQuietly();
                }
            }

            $predicted[$i] = (float) ($prediction->predicted_days ?? $estimates[$i]);
        }

        return [$predicted, $fromMl];
    }

    /** Same input_features ManuscriptController::store() stores for each early model. */
    private function featuresFor(string $stage, Manuscript $manuscript): array
    {
        $features = [
            'subject_area' => $manuscript->subjectArea->name ?? null,
            'page_count'   => $manuscript->page_count,
        ];

        if ($stage !== 'initial_assessment') {
            return $features;
        }

        // RF-1 also takes the EIC's workload and average assessment time.
        $eicId = $manuscript->journal?->eic_id;

        if (! $eicId) {
            return ['subject_area' => $features['subject_area'], 'eic_workload' => 0, 'avg_eic_duration' => null];
        }

        return [
            'subject_area'     => $features['subject_area'],
            'eic_workload'     => Manuscript::where('stage', 'initial_assessment')
                ->whereHas('journal', fn ($q) => $q->where('eic_id', $eicId))->count(),
            'avg_eic_duration' => Manuscript::whereHas('journal', fn ($q) => $q->where('eic_id', $eicId))
                ->whereNotNull('actual_initial_assessment_days')->avg('actual_initial_assessment_days'),
        ];
    }

    private function inclusiveDays(int $start, int $end): float
    {
        return (float) ($end - $start + 1);
    }

    /** Manuscript columns written when a stage starts. */
    private function startedColumns(string $key, CarbonImmutable $at): array
    {
        return match ($key) {
            'pr'   => ['peer_review_started_at' => $at],
            'rev'  => ['revision_started_at' => $at],
            'prod' => ['production_started_at' => $at],
            'pub'  => ['publication_started_at' => $at],
            default => [],
        };
    }

    /** Manuscript columns written when a stage ends. */
    private function completedColumns(string $key, CarbonImmutable $at, float $days): array
    {
        return match ($key) {
            'ia'   => ['initial_assessment_completed_at' => $at, 'actual_initial_assessment_days' => $days],
            'pr'   => ['peer_review_completed_at' => $at, 'actual_peer_review_days' => $days],
            'rev'  => ['revision_completed_at' => $at, 'actual_revision_days' => $days],
            'prod' => ['production_completed_at' => $at, 'actual_production_days' => $days],
            'pub'  => ['publication_completed_at' => $at, 'actual_publication_days' => $days],
        };
    }

    private function predictedColumns(array $predicted): array
    {
        return [
            'predicted_initial_assessment_days' => $predicted[0],
            'predicted_production_days'         => $predicted[3],
            'predicted_publication_days'        => $predicted[4],
        ];
    }
}