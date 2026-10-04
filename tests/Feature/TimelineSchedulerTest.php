<?php

namespace Tests\Feature;

use App\Models\HistoricalBaseline;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\ScheduleAdjustment;
use App\Models\StageSchedule;
use App\Models\SubjectArea;
use App\Models\User;
use App\Services\ScheduleException;
use App\Services\TimelineScheduler;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Phase 2: TimelineScheduler. Pure scheduling logic: no controllers,
 * routes, observers or UI are involved yet.
 */
class TimelineSchedulerTest extends TestCase
{
    use RefreshDatabase;

    private Manuscript $manuscript;
    private User $eic;
    private TimelineScheduler $scheduler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->scheduler = app(TimelineScheduler::class);

        $this->eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $journal = Journal::create([
            'title' => 'Journal of Biology',
            'abbreviation' => 'JOB-' . uniqid(),
            'acronym' => 'JOB',
            'description' => 'Test journal.',
            'ref_prefix' => 'JOB',
            'ref_year' => (string) now()->year,
            'ref_digits' => 4,
            'eic_id' => $this->eic->id,
            'is_active' => true,
        ]);

        $this->manuscript = Manuscript::create([
            'user_id' => $author->id,
            'journal_id' => $journal->id,
            'reference_no' => 'JOB-' . uniqid(),
            'title' => 'A Study on Something Biological',
            'abstract' => 'Test abstract.',
            'subject_area_id' => SubjectArea::create(['name' => 'Biology'])->id,
            'page_count' => 10,
            'stage' => 'peer_review',
        ]);
    }

    private function makeUser(string $first, string $last, string $email, string $role): User
    {
        $user = User::create([
            'first_name' => $first,
            'last_name' => $last,
            'email' => $email,
            'password' => Hash::make('Demo1234!'),
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    /** Prediction rows for all five stages, then initialize from Oct 1, 2026. */
    private function initialize(array $days = [3, 14, 7, 5, 2]): void
    {
        foreach (array_keys(StageSchedule::STAGES) as $i => $stage) {
            MlPrediction::create([
                'manuscript_id' => $this->manuscript->id,
                'stage' => $stage,
                'model_version' => 'test_v1',
                'predicted_days' => $days[$i],
                'predicted_at' => now(),
            ]);
        }

        $this->scheduler->initialize($this->manuscript, CarbonImmutable::parse('2026-10-01'));
    }

    private function row(string $stage): StageSchedule
    {
        return StageSchedule::where('manuscript_id', $this->manuscript->id)->where('stage', $stage)->firstOrFail();
    }

    /** @return array<string, string> stage => "Y-m-d..Y-m-d" */
    private function dates(): array
    {
        return StageSchedule::where('manuscript_id', $this->manuscript->id)
            ->orderBy('position')->get()
            ->mapWithKeys(fn ($r) => [$r->stage => $r->scheduled_start_date->toDateString() . '..' . $r->scheduled_end_date->toDateString()])
            ->all();
    }

    private function auditCount(?string $action = null): int
    {
        return ScheduleAdjustment::where('manuscript_id', $this->manuscript->id)
            ->when($action, fn ($q) => $q->where('action', $action))
            ->count();
    }

    private const BASELINE_DATES = [
        'initial_assessment' => '2026-10-01..2026-10-03',
        'peer_review'        => '2026-10-04..2026-10-17',
        'revision'           => '2026-10-18..2026-10-24',
        'production'         => '2026-10-25..2026-10-29',
        'publication'        => '2026-10-30..2026-10-31',
    ];

    // ---------------------------------------------------------------- initialize

    public function test_initialize_copies_ml_to_scheduled_and_lays_out_inclusive_dates(): void
    {
        $this->initialize();

        $this->assertSame(self::BASELINE_DATES, $this->dates());

        $pr = $this->row('peer_review');
        $this->assertSame('14.00', $pr->ml_estimated_duration);
        $this->assertSame(14, $pr->scheduled_duration);
        $this->assertSame(2, $pr->position);
        $this->assertFalse($pr->is_manually_adjusted);
        $this->assertNull($pr->actual_start_date);
    }

    public function test_initialize_is_idempotent(): void
    {
        $this->initialize();
        $this->row('peer_review')->update(['scheduled_duration' => 20]);

        $this->scheduler->initialize($this->manuscript, CarbonImmutable::parse('2027-01-01'));

        $this->assertSame(5, StageSchedule::where('manuscript_id', $this->manuscript->id)->count());
        $this->assertSame(20, $this->row('peer_review')->scheduled_duration);
    }

    public function test_initialize_rounds_half_up_with_a_one_day_minimum(): void
    {
        $this->initialize([11.25, 8.5, 0.3, 4.49, 2.0]);

        $this->assertSame(11, $this->row('initial_assessment')->scheduled_duration);
        $this->assertSame(9, $this->row('peer_review')->scheduled_duration);
        $this->assertSame(1, $this->row('revision')->scheduled_duration);
        $this->assertSame(4, $this->row('production')->scheduled_duration);
        // The raw ML value is preserved untouched.
        $this->assertSame('11.25', $this->row('initial_assessment')->ml_estimated_duration);
    }

    public function test_initialize_falls_back_to_baseline_then_default_when_ml_has_no_value(): void
    {
        HistoricalBaseline::create(['stage' => 'peer_review', 'mean_days' => 20.4, 'sample_size' => 6]);

        foreach (array_keys(StageSchedule::STAGES) as $stage) {
            MlPrediction::create([
                'manuscript_id' => $this->manuscript->id, 'stage' => $stage,
                'model_version' => 'test_v1', 'predicted_days' => null,
            ]);
        }

        $this->scheduler->initialize($this->manuscript, CarbonImmutable::parse('2026-10-01'));

        $pr = $this->row('peer_review');
        $this->assertSame(20, $pr->scheduled_duration);   // baseline
        $this->assertNull($pr->ml_estimated_duration);    // never invented
        $this->assertSame(3, $this->row('initial_assessment')->scheduled_duration); // default
    }

    // ---------------------------------------------------------------- adjust

    public function test_peer_review_14_to_18_cascades_to_the_required_dates(): void
    {
        $this->initialize();
        $mlBefore = MlPrediction::where('manuscript_id', $this->manuscript->id)->pluck('predicted_days', 'stage')->all();

        $result = $this->scheduler->adjust($this->manuscript, 'peer_review', 18, null, $this->eic, 'Reviewer needs more time');

        $this->assertTrue($result->applied);
        $this->assertFalse($result->needsResolution);
        $this->assertSame([
            'initial_assessment' => '2026-10-01..2026-10-03',
            'peer_review'        => '2026-10-04..2026-10-21',
            'revision'           => '2026-10-22..2026-10-28',
            'production'         => '2026-10-29..2026-11-02',
            'publication'        => '2026-11-03..2026-11-04',
        ], $this->dates());

        // ML value preserved, scheduled value changed, flagged as manual.
        $pr = $this->row('peer_review');
        $this->assertSame('14.00', $pr->ml_estimated_duration);
        $this->assertSame(18, $pr->scheduled_duration);
        $this->assertSame(18, $pr->manual_adjusted_duration);
        $this->assertTrue($pr->is_manually_adjusted);

        // Downstream durations untouched; only their dates moved.
        $this->assertSame(7, $this->row('revision')->scheduled_duration);
        $this->assertFalse($this->row('revision')->is_manually_adjusted);

        // ml_predictions is never written by the scheduler.
        $this->assertSame($mlBefore, MlPrediction::where('manuscript_id', $this->manuscript->id)->pluck('predicted_days', 'stage')->all());

        // Audit: one manual_adjust (with reason + user) and one cascade_shift per moved stage.
        $adjust = ScheduleAdjustment::where('action', 'manual_adjust')->firstOrFail();
        $this->assertSame('peer_review', $adjust->stage);
        $this->assertSame($this->eic->id, $adjust->user_id);
        $this->assertSame(14, $adjust->previous_duration);
        $this->assertSame(18, $adjust->new_duration);
        $this->assertSame('2026-10-17', $adjust->previous_end->toDateString());
        $this->assertSame('2026-10-21', $adjust->new_end->toDateString());
        $this->assertSame('Reviewer needs more time', $adjust->reason);
        $this->assertSame(3, $this->auditCount('cascade_shift'));
    }

    public function test_adjust_accepts_an_end_date_instead_of_a_duration(): void
    {
        $this->initialize();

        $this->scheduler->adjust($this->manuscript, 'peer_review', null, CarbonImmutable::parse('2026-10-21'), $this->eic);

        $this->assertSame(18, $this->row('peer_review')->scheduled_duration);
        $this->assertSame('2026-11-04', $this->row('publication')->scheduled_end_date->toDateString());
    }

    public function test_preview_returns_the_same_changes_but_saves_nothing(): void
    {
        $this->initialize();

        $preview = $this->scheduler->preview($this->manuscript, 'peer_review', 18);

        $this->assertFalse($preview->applied);
        $this->assertFalse($preview->needsResolution);
        $this->assertSame(['peer_review', 'revision', 'production', 'publication'], array_column($preview->changes, 'stage'));

        $pub = collect($preview->changes)->firstWhere('stage', 'publication');
        $this->assertSame('2026-11-03', $pub['new_start']);
        $this->assertSame('2026-11-04', $pub['new_end']);
        $this->assertSame(4, $pub['shift_days']);

        $this->assertSame(self::BASELINE_DATES, $this->dates());
        $this->assertSame(0, $this->auditCount());
    }

    public function test_a_change_that_changes_nothing_writes_nothing(): void
    {
        $this->initialize();

        $result = $this->scheduler->adjust($this->manuscript, 'peer_review', 14, null, $this->eic);

        $this->assertFalse($result->applied);
        $this->assertSame([], $result->changes);
        $this->assertSame(0, $this->auditCount());
        $this->assertFalse($this->row('peer_review')->is_manually_adjusted);
    }

    public function test_shrinking_a_stage_pulls_later_stages_earlier(): void
    {
        $this->initialize();

        $this->scheduler->adjust($this->manuscript, 'peer_review', 10, null, $this->eic);

        $this->assertSame('2026-10-13', $this->row('peer_review')->scheduled_end_date->toDateString());
        $this->assertSame('2026-10-14', $this->row('revision')->scheduled_start_date->toDateString());
        $this->assertSame('2026-10-27', $this->row('publication')->scheduled_end_date->toDateString());
    }

    // ---------------------------------------------------------------- guards

    public function test_invalid_requests_are_rejected_and_save_nothing(): void
    {
        $this->initialize();

        $cases = [
            'zero duration'        => fn () => $this->scheduler->adjust($this->manuscript, 'peer_review', 0, null, $this->eic),
            'over 365'             => fn () => $this->scheduler->adjust($this->manuscript, 'peer_review', 366, null, $this->eic),
            'nothing supplied'     => fn () => $this->scheduler->adjust($this->manuscript, 'peer_review', null, null, $this->eic),
            'end before start'     => fn () => $this->scheduler->adjust($this->manuscript, 'peer_review', null, CarbonImmutable::parse('2026-10-01'), $this->eic),
            'duration/end differ'  => fn () => $this->scheduler->adjust($this->manuscript, 'peer_review', 5, CarbonImmutable::parse('2026-10-21'), $this->eic),
            'unknown stage'        => fn () => $this->scheduler->adjust($this->manuscript, 'twg_endorsement', 5, null, $this->eic),
            'unknown resolution'   => fn () => $this->scheduler->adjust($this->manuscript, 'peer_review', 18, null, $this->eic, null, 'whatever'),
        ];

        foreach ($cases as $label => $call) {
            try {
                $call();
                $this->fail("Expected ScheduleException for: {$label}");
            } catch (ScheduleException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(self::BASELINE_DATES, $this->dates());
        $this->assertSame(0, $this->auditCount());
    }

    public function test_completed_skipped_and_locked_stages_cannot_be_adjusted(): void
    {
        $this->initialize();
        $this->scheduler->markCompleted($this->manuscript, 'initial_assessment', CarbonImmutable::parse('2026-10-03'));
        $this->scheduler->skipStage($this->manuscript, 'revision');
        $this->scheduler->lock($this->manuscript, 'production', $this->eic);

        foreach (['initial_assessment', 'revision', 'production'] as $stage) {
            try {
                $this->scheduler->adjust($this->manuscript, $stage, 9, null, $this->eic);
                $this->fail("Expected ScheduleException for {$stage}");
            } catch (ScheduleException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    // ---------------------------------------------------------------- locked conflicts

    public function test_locked_conflict_saves_nothing_until_a_resolution_is_chosen(): void
    {
        $this->initialize();
        $this->scheduler->lock($this->manuscript, 'production', $this->eic);
        $auditBefore = $this->auditCount();

        $result = $this->scheduler->adjust($this->manuscript, 'peer_review', 18, null, $this->eic);

        $this->assertFalse($result->applied);
        $this->assertTrue($result->needsResolution);
        $this->assertSame([[
            'stage' => 'production',
            'locked_start' => '2026-10-25',
            'locked_end' => '2026-10-29',
            'would_start' => '2026-10-29',
        ]], $result->conflicts);

        // Nothing written: dates, durations, flags and audit all unchanged.
        $this->assertSame(self::BASELINE_DATES, $this->dates());
        $this->assertSame(14, $this->row('peer_review')->scheduled_duration);
        $this->assertTrue($this->row('production')->is_locked);
        $this->assertSame($auditBefore, $this->auditCount());
    }

    public function test_keep_locked_leaves_the_locked_stage_exactly_where_it_is(): void
    {
        $this->initialize();
        $this->scheduler->lock($this->manuscript, 'production', $this->eic);

        $result = $this->scheduler->adjust(
            $this->manuscript, 'peer_review', 18, null, $this->eic, null, TimelineScheduler::RESOLUTION_KEEP_LOCKED
        );

        $this->assertTrue($result->applied);
        $this->assertSame('2026-10-22..2026-10-28', $this->dates()['revision']);
        $this->assertSame('2026-10-25..2026-10-29', $this->dates()['production']);
        $this->assertSame('2026-10-30..2026-10-31', $this->dates()['publication']);
        $this->assertTrue($this->row('production')->is_locked);
    }

    public function test_unlock_and_shift_unlocks_and_moves_and_chains_through_further_locks(): void
    {
        $this->initialize();
        $this->scheduler->lock($this->manuscript, 'production', $this->eic);
        $this->scheduler->lock($this->manuscript, 'publication', $this->eic);

        $result = $this->scheduler->adjust(
            $this->manuscript, 'peer_review', 18, null, $this->eic, null, TimelineScheduler::RESOLUTION_UNLOCK_AND_SHIFT
        );

        $this->assertTrue($result->applied);
        $this->assertEqualsCanonicalizing(['production', 'publication'], $result->unlocked);
        $this->assertSame('2026-10-29..2026-11-02', $this->dates()['production']);
        $this->assertSame('2026-11-03..2026-11-04', $this->dates()['publication']);
        $this->assertFalse($this->row('production')->is_locked);
        $this->assertFalse($this->row('publication')->is_locked);
        $this->assertSame(2, $this->auditCount('unlock'));
    }

    public function test_a_locked_stage_is_not_a_conflict_when_the_shift_clears_it(): void
    {
        $this->initialize();
        $this->scheduler->lock($this->manuscript, 'publication', $this->eic);

        // Shrink peer review: later stages move earlier, nothing overlaps publication.
        $result = $this->scheduler->adjust($this->manuscript, 'peer_review', 10, null, $this->eic);

        $this->assertTrue($result->applied);
        $this->assertSame([], $result->conflicts);
        $this->assertSame('2026-10-30..2026-10-31', $this->dates()['publication']);
    }

    // ---------------------------------------------------------------- ML update

    public function test_apply_ml_update_sets_scheduled_to_the_new_ml_value_and_recalculates(): void
    {
        $this->initialize();
        $this->scheduler->adjust($this->manuscript, 'peer_review', 18, null, $this->eic);

        // What the Phase 3 observer will do on an ML recalc.
        $this->row('peer_review')->update([
            'previous_ml_estimated_duration' => 14,
            'ml_estimated_duration' => 11,
            'ml_update_pending' => true,
        ]);

        $result = $this->scheduler->applyMlUpdate($this->manuscript, 'peer_review', $this->eic);

        $this->assertTrue($result->applied);
        $pr = $this->row('peer_review');
        $this->assertSame('11.00', $pr->ml_estimated_duration);
        $this->assertSame(11, $pr->scheduled_duration);
        $this->assertNull($pr->manual_adjusted_duration);
        $this->assertFalse($pr->is_manually_adjusted);
        $this->assertFalse($pr->ml_update_pending);
        $this->assertSame('2026-10-04..2026-10-14', $this->dates()['peer_review']);
        $this->assertSame('2026-10-15..2026-10-21', $this->dates()['revision']);
        $this->assertSame('2026-10-22..2026-10-26', $this->dates()['production']);
        $this->assertSame('2026-10-27..2026-10-28', $this->dates()['publication']);

        $audit = ScheduleAdjustment::where('action', 'apply_ml')->firstOrFail();
        $this->assertSame(18, $audit->previous_duration);
        $this->assertSame(11, $audit->new_duration);
    }

    public function test_keep_schedule_keeps_the_scheduled_duration_and_clears_the_flag(): void
    {
        $this->initialize();
        $this->scheduler->adjust($this->manuscript, 'peer_review', 18, null, $this->eic);
        $datesBefore = $this->dates();

        $this->row('peer_review')->update(['ml_estimated_duration' => 11, 'ml_update_pending' => true]);

        $this->scheduler->keepSchedule($this->manuscript, 'peer_review', $this->eic);

        $pr = $this->row('peer_review');
        $this->assertSame('11.00', $pr->ml_estimated_duration); // new ML value kept
        $this->assertSame(18, $pr->scheduled_duration);          // schedule kept
        $this->assertTrue($pr->is_manually_adjusted);
        $this->assertFalse($pr->ml_update_pending);
        $this->assertSame($datesBefore, $this->dates());

        $audit = ScheduleAdjustment::where('action', 'keep_schedule')->firstOrFail();
        $this->assertSame(18, $audit->previous_duration);
        $this->assertSame(18, $audit->new_duration);
    }

    public function test_apply_and_keep_require_a_pending_update(): void
    {
        $this->initialize();

        foreach ([
            fn () => $this->scheduler->applyMlUpdate($this->manuscript, 'peer_review', $this->eic),
            fn () => $this->scheduler->keepSchedule($this->manuscript, 'peer_review', $this->eic),
        ] as $call) {
            try {
                $call();
                $this->fail('Expected ScheduleException');
            } catch (ScheduleException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_apply_ml_update_into_a_locked_stage_needs_a_resolution_too(): void
    {
        $this->initialize();
        $this->scheduler->lock($this->manuscript, 'production', $this->eic);
        $this->row('peer_review')->update(['ml_estimated_duration' => 18, 'ml_update_pending' => true]);

        $result = $this->scheduler->applyMlUpdate($this->manuscript, 'peer_review', $this->eic);

        $this->assertTrue($result->needsResolution);
        $this->assertSame(14, $this->row('peer_review')->scheduled_duration);
        $this->assertTrue($this->row('peer_review')->ml_update_pending);
    }

    // ---------------------------------------------------------------- lock

    public function test_lock_and_unlock_are_audited_and_idempotent(): void
    {
        $this->initialize();

        $this->scheduler->lock($this->manuscript, 'production', $this->eic);
        $this->scheduler->lock($this->manuscript, 'production', $this->eic);
        $this->assertTrue($this->row('production')->is_locked);
        $this->assertSame(1, $this->auditCount('lock'));

        $this->scheduler->unlock($this->manuscript, 'production', $this->eic);
        $this->scheduler->unlock($this->manuscript, 'production', $this->eic);
        $this->assertFalse($this->row('production')->is_locked);
        $this->assertSame(1, $this->auditCount('unlock'));
    }

    public function test_a_completed_stage_cannot_be_locked(): void
    {
        $this->initialize();
        $this->scheduler->markCompleted($this->manuscript, 'initial_assessment', CarbonImmutable::parse('2026-10-03'));

        $this->expectException(ScheduleException::class);
        $this->scheduler->lock($this->manuscript, 'initial_assessment', $this->eic);
    }

    // ---------------------------------------------------------------- actuals

    public function test_actuals_are_stored_separately_and_pull_later_stages_to_the_real_end(): void
    {
        $this->initialize();

        $this->scheduler->markStarted($this->manuscript, 'initial_assessment', CarbonImmutable::parse('2026-10-01'));
        $result = $this->scheduler->markCompleted(
            $this->manuscript, 'initial_assessment', CarbonImmutable::parse('2026-10-02'), 1.5
        );

        $ia = $this->row('initial_assessment');
        $this->assertSame('2026-10-01', $ia->actual_start_date->toDateString());
        $this->assertSame('2026-10-02', $ia->actual_end_date->toDateString());
        $this->assertSame('1.50', $ia->actual_duration);
        $this->assertTrue($ia->isCompleted());

        // ML and scheduled values untouched; the scheduled dates did not move.
        $this->assertSame('3.00', $ia->ml_estimated_duration);
        $this->assertSame(3, $ia->scheduled_duration);
        $this->assertSame('2026-10-01..2026-10-03', $this->dates()['initial_assessment']);

        // Finished a day early, so peer review starts the day after the ACTUAL end.
        $this->assertTrue($result->applied);
        $this->assertSame('2026-10-03..2026-10-16', $this->dates()['peer_review']);
        $this->assertSame('2026-10-29..2026-10-30', $this->dates()['publication']);
    }

    public function test_completed_stages_never_move_when_a_later_stage_is_adjusted(): void
    {
        $this->initialize();
        $this->scheduler->markCompleted($this->manuscript, 'initial_assessment', CarbonImmutable::parse('2026-10-03'));
        $this->scheduler->adjust($this->manuscript, 'peer_review', 18, null, $this->eic);

        $this->assertSame('2026-10-01..2026-10-03', $this->dates()['initial_assessment']);
        $this->assertSame('2026-10-04..2026-10-21', $this->dates()['peer_review']);
    }

    public function test_mark_started_never_overwrites_and_mark_completed_is_idempotent(): void
    {
        $this->initialize();

        $this->scheduler->markStarted($this->manuscript, 'peer_review', CarbonImmutable::parse('2026-10-04'));
        $this->scheduler->markStarted($this->manuscript, 'peer_review', CarbonImmutable::parse('2026-10-09'));
        $this->assertSame('2026-10-04', $this->row('peer_review')->actual_start_date->toDateString());

        $this->scheduler->markCompleted($this->manuscript, 'peer_review', CarbonImmutable::parse('2026-10-15'));
        $first = $this->row('peer_review')->actual_duration;
        $this->assertSame('12.00', $first); // inclusive Oct 4..15

        $second = $this->scheduler->markCompleted($this->manuscript, 'peer_review', CarbonImmutable::parse('2026-10-30'));
        $this->assertFalse($second->applied);
        $this->assertSame('2026-10-15', $this->row('peer_review')->actual_end_date->toDateString());
    }

    public function test_workflow_hooks_are_a_quiet_no_op_without_schedule_rows(): void
    {
        $this->assertNull($this->scheduler->markStarted($this->manuscript, 'peer_review'));
        $this->assertFalse($this->scheduler->markCompleted($this->manuscript, 'peer_review')->applied);
        $this->assertFalse($this->scheduler->skipStage($this->manuscript, 'revision')->applied);
        $this->assertSame(0, StageSchedule::count());
    }

    // ---------------------------------------------------------------- skip

    public function test_skipping_revision_closes_the_gap_and_unskipping_restores_it(): void
    {
        $this->initialize();

        $this->scheduler->skipStage($this->manuscript, 'revision');

        $this->assertTrue($this->row('revision')->is_skipped);
        $this->assertSame('2026-10-18..2026-10-22', $this->dates()['production']);
        $this->assertSame('2026-10-23..2026-10-24', $this->dates()['publication']);

        $this->scheduler->skipStage($this->manuscript, 'revision', false);

        $this->assertFalse($this->row('revision')->is_skipped);
        $this->assertSame(self::BASELINE_DATES, $this->dates());
    }

    public function test_a_completed_stage_is_never_skipped(): void
    {
        $this->initialize();
        $this->scheduler->markCompleted($this->manuscript, 'revision', CarbonImmutable::parse('2026-10-20'));

        $result = $this->scheduler->skipStage($this->manuscript, 'revision');

        $this->assertFalse($result->applied);
        $this->assertFalse($this->row('revision')->is_skipped);
    }

    public function test_automatic_recalculation_never_moves_a_locked_stage(): void
    {
        $this->initialize();
        $this->scheduler->lock($this->manuscript, 'production', $this->eic);

        $result = $this->scheduler->skipStage($this->manuscript, 'revision');

        // Revision removed -> production would start earlier, but it is locked.
        $this->assertSame('2026-10-25..2026-10-29', $this->dates()['production']);
        $this->assertSame([], $result->conflicts);
    }
    public function test_a_late_completion_reports_a_locked_overlap_instead_of_moving_the_locked_stage(): void
    {
        $this->initialize();
        $this->scheduler->lock($this->manuscript, 'production', $this->eic);

        // Peer review finishes 11 days late (Oct 28 instead of Oct 17).
        $result = $this->scheduler->markCompleted($this->manuscript, 'peer_review', CarbonImmutable::parse('2026-10-28'));

        $this->assertSame('2026-10-25..2026-10-29', $this->dates()['production']);
        $this->assertTrue($this->row('production')->is_locked);
        $this->assertSame(['production'], array_column($result->conflicts, 'stage'));
        $this->assertSame('2026-10-29..2026-11-04', $this->dates()['revision']);
    }
}
