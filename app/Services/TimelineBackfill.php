<?php

namespace App\Services;

use App\Models\EditorialFeedback;
use App\Models\Manuscript;
use App\Models\ScheduleAdjustment;
use App\Models\StageSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Phase 8: create stage_schedules for manuscripts that were already in
 * flight when the timeline feature shipped.
 *
 * What it does
 *  - Lays the schedule out with TimelineScheduler::initialize() (ML values
 *    copied into ml_estimated_duration and scheduled_duration, dates from
 *    the submission date).
 *  - Replays the stages the manuscript has already finished, from the
 *    timestamps it already has, through the normal markStarted /
 *    markCompleted / skipStage hooks, so the dates cascade the same way
 *    they do for new manuscripts.
 *
 * What it never does
 *  - Never touches a manuscript that already has schedule rows (idempotent).
 *  - Never writes production_started_at / publication_started_at (or any
 *    other manuscripts column) and never writes to ml_predictions.
 *  - Never guesses a date. A manuscript whose finished stages are missing a
 *    timestamp is skipped and reported, not filled in.
 *  - Leaves no audit rows behind: the cascade_shift rows the replay creates
 *    are the backfill's own bookkeeping, not decisions anyone made.
 */
class TimelineBackfill
{
    /** Manuscript stages that come before production (revision included). */
    private const BEFORE_PRODUCTION = [
        'initial_assessment', 'editor_assignment', 'reviewer_assignment', 'peer_review',
        'editor_recommendation', 'final_editorial_decision', 'revision',
    ];

    public function __construct(private TimelineScheduler $scheduler)
    {
    }

    /**
     * @return array{
     *   created: int, already_scheduled: int, rejected: int, published: int,
     *   needs_review: array<int, array{reference_no: string, reason: string}>,
     *   stages_completed: int, stages_skipped: int, dry_run: bool
     * }
     */
    public function run(bool $dryRun = false): array
    {
        $totals = [
            'created' => 0, 'already_scheduled' => 0, 'rejected' => 0, 'published' => 0,
            'needs_review' => [], 'stages_completed' => 0, 'stages_skipped' => 0, 'dry_run' => $dryRun,
        ];

        // The replay below relies on dates cascading from each completed stage, so it always
        // uses the automatic layout, whatever timeline.scheduling_mode is. Rebuilt history is
        // not a schedule the EIC chose; the EIC can still edit every stage afterwards.
        $previousMode = config('timeline.scheduling_mode');
        config(['timeline.scheduling_mode' => 'auto']);

        // A dry run does the real work inside a transaction and rolls it back,
        // so the report is exactly what a real run would produce and nothing is saved.
        DB::beginTransaction();

        try {
            Manuscript::query()->orderBy('id')->chunkById(100, function ($manuscripts) use (&$totals) {
                foreach ($manuscripts as $manuscript) {
                    $this->backfillOne($manuscript, $totals);
                }
            });
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        } finally {
            config(['timeline.scheduling_mode' => $previousMode]);
        }

        $dryRun ? DB::rollBack() : DB::commit();

        return $totals;
    }

    private function backfillOne(Manuscript $manuscript, array &$totals): void
    {
        if (StageSchedule::where('manuscript_id', $manuscript->id)->exists()) {
            $totals['already_scheduled']++;

            return;
        }

        $stage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? '') : (string) $manuscript->stage;

        if ($manuscript->published_at !== null || $stage === 'publication') {
            $totals['published']++;

            return;
        }

        if ($this->isRejected($manuscript)) {
            $totals['rejected']++;

            return;
        }

        $plan = $this->planFor($manuscript, $stage);

        if (is_string($plan)) {
            $totals['needs_review'][] = ['reference_no' => (string) $manuscript->reference_no, 'reason' => $plan];

            return;
        }

        $this->scheduler->withoutAuditEvents(function () use ($manuscript, $plan, &$totals) {
            $this->scheduler->initialize($manuscript, CarbonImmutable::parse(($manuscript->created_at ?? now())->toDateString()));

            foreach ($plan as $stageName => $step) {
                if ($step['skip'] ?? false) {
                    $this->scheduler->skipStage($manuscript, $stageName, true);
                    $totals['stages_skipped']++;

                    continue;
                }

                if ($step['start'] ?? null) {
                    $this->scheduler->markStarted($manuscript, $stageName, $step['start']);
                }

                if ($step['end'] ?? null) {
                    $this->scheduler->markCompleted($manuscript, $stageName, $step['end'], $step['days'] ?? null);
                    $totals['stages_completed']++;
                }
            }
        });

        // The replay's own cascade_shift rows are not history anyone made.
        ScheduleAdjustment::where('manuscript_id', $manuscript->id)->delete();

        $totals['created']++;
    }

    /**
     * What this manuscript has already done, from its existing timestamps.
     *
     * @return array<string, array>|string  the replay steps, or a reason it cannot be rebuilt
     */
    private function planFor(Manuscript $m, string $stage): array|string
    {
        $plan = [];
        $beyondProduction = ! in_array($stage, self::BEFORE_PRODUCTION, true);

        // Initial assessment
        $plan['initial_assessment'] = ['start' => $m->created_at];

        if ($m->initial_assessment_completed_at) {
            $plan['initial_assessment']['end']  = $m->initial_assessment_completed_at;
            $plan['initial_assessment']['days'] = $m->actual_initial_assessment_days !== null ? (float) $m->actual_initial_assessment_days : null;
        } elseif ($stage !== 'initial_assessment') {
            return 'Past initial assessment but initial_assessment_completed_at is empty.';
        }

        // Peer review
        if ($m->peer_review_started_at) {
            $plan['peer_review'] = ['start' => $m->peer_review_started_at];

            if ($m->peer_review_completed_at) {
                $plan['peer_review']['end']  = $m->peer_review_completed_at;
                $plan['peer_review']['days'] = $m->actual_peer_review_days !== null ? (float) $m->actual_peer_review_days : null;
            } elseif ($m->revision_started_at || $beyondProduction || $stage === 'revision') {
                return 'Past peer review but peer_review_completed_at is empty.';
            }
        } elseif ($m->revision_started_at || $beyondProduction || $stage === 'revision') {
            return 'Past peer review but peer_review_started_at is empty.';
        }

        // Revision: exists only if the EIC asked for one.
        if ($m->revision_started_at) {
            $plan['revision'] = ['start' => $m->revision_started_at];

            if ($m->revision_completed_at) {
                $plan['revision']['end']  = $m->revision_completed_at;
                $plan['revision']['days'] = $m->actual_revision_days !== null ? (float) $m->actual_revision_days : null;
            } elseif ($beyondProduction) {
                return 'Past revision but revision_completed_at is empty.';
            }
        } elseif ($beyondProduction) {
            $plan['revision'] = ['skip' => true];
        }

        // Production and publication start only from the new Phase 3 columns;
        // an old manuscript simply has not recorded them, and we do not invent them.
        if ($m->production_started_at) {
            $plan['production'] = ['start' => $m->production_started_at];

            if ($m->production_completed_at) {
                $plan['production']['end'] = $m->production_completed_at;
            }
        }

        if ($m->publication_started_at) {
            $plan['publication'] = ['start' => $m->publication_started_at];
        }

        return $plan;
    }

    /** Same rule as DelayDetector: an EIC reject ends the workflow. */
    private function isRejected(Manuscript $manuscript): bool
    {
        return EditorialFeedback::where('manuscript_id', $manuscript->id)
            ->where('role_type', 'eic')
            ->where('recommendation', 'reject')
            ->exists();
    }
}
