<?php

namespace Tests\Feature;

use App\Models\EditorialFeedback;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\ScheduleAlert;
use App\Models\StageSchedule;
use App\Models\SubjectArea;
use App\Models\User;
use App\Notifications\ManuscriptNotification;
use App\Services\DelayDetector;
use App\Services\TimelineScheduler;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Phase 5: timeline:check-delays. Schedule from setUp (start Oct 1, ML 3/14/7/5/2):
 *   initial_assessment Oct 1-3, peer_review Oct 4-17, revision Oct 18-24,
 *   production Oct 25-29, publication Oct 30-31.
 */
class DelayDetectionTest extends TestCase
{
    use RefreshDatabase;

    private Manuscript $manuscript;
    private User $eic;
    private TimelineScheduler $scheduler;
    private DelayDetector $detector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->scheduler = app(TimelineScheduler::class);
        $this->detector  = app(DelayDetector::class);

        $this->eic = User::create([
            'first_name' => 'Elena', 'last_name' => 'Ilagan', 'email' => 'eic@manusight.test',
            'password' => Hash::make('Demo1234!'), 'email_verified_at' => now(),
        ]);
        $this->eic->assignRole('eic');

        $author = User::create([
            'first_name' => 'Andres', 'last_name' => 'Cruz', 'email' => 'author@manusight.test',
            'password' => Hash::make('Demo1234!'), 'email_verified_at' => now(),
        ]);
        $author->assignRole('author');

        $journal = Journal::create([
            'title' => 'Journal of Biology', 'abbreviation' => 'JOB-' . uniqid(), 'acronym' => 'JOB',
            'description' => 'Test journal.', 'ref_prefix' => 'JOB', 'ref_year' => (string) now()->year,
            'ref_digits' => 4, 'eic_id' => $this->eic->id, 'is_active' => true,
        ]);

        $this->manuscript = Manuscript::create([
            'user_id' => $author->id, 'journal_id' => $journal->id, 'reference_no' => 'JOB-' . uniqid(),
            'title' => 'A Study on Something Biological', 'abstract' => 'Test abstract.',
            'subject_area_id' => SubjectArea::create(['name' => 'Biology'])->id, 'page_count' => 10,
            'stage' => 'peer_review',
        ]);

        foreach (array_keys(StageSchedule::STAGES) as $i => $stage) {
            MlPrediction::create([
                'manuscript_id' => $this->manuscript->id, 'stage' => $stage, 'model_version' => 'test_v1',
                'predicted_days' => [3, 14, 7, 5, 2][$i], 'predicted_at' => now(),
            ]);
        }

        $this->scheduler->initialize($this->manuscript, CarbonImmutable::parse('2026-10-01'));
        $this->start('initial_assessment', '2026-10-01');
        $this->finish('initial_assessment', '2026-10-03');
        $this->start('peer_review', '2026-10-04');

        // Phase 4: workflow hooks now raise alerts immediately (at the real clock). These tests
        // measure the detector's own runs on faked dates, so start from a clean alert table.
        ScheduleAlert::query()->delete();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function start(string $stage, string $date): void
    {
        $this->scheduler->markStarted($this->manuscript, $stage, CarbonImmutable::parse($date));
    }

    private function finish(string $stage, string $date, float $days = 2.0): void
    {
        $this->scheduler->markCompleted($this->manuscript, $stage, CarbonImmutable::parse($date), $days);
    }

    private function runOn(string $date): array
    {
        Carbon::setTestNow(CarbonImmutable::parse($date)->setTime(7, 0));
        $this->manuscript->unsetRelation('stageSchedules');

        return $this->detector->run();
    }

    private function types(?string $stage = null): array
    {
        return ScheduleAlert::unresolved()
            ->when($stage, fn ($q) => $q->where('stage', $stage))
            ->orderBy('stage')->orderBy('type')
            ->get()->map(fn ($a) => $a->stage . ':' . $a->type)->all();
    }

    public function test_nothing_fires_while_a_stage_is_on_track(): void
    {
        $this->runOn('2026-10-08');

        $this->assertSame([], $this->types());
    }

    public function test_overdue_fires_once_the_scheduled_end_has_passed(): void
    {
        $this->runOn('2026-10-17');
        $this->assertNotContains('peer_review:overdue', $this->types());

        $this->runOn('2026-10-20');
        $this->assertContains('peer_review:overdue', $this->types());
        $this->assertStringContainsString('3 days overdue', ScheduleAlert::where('type', 'overdue')->firstOrFail()->message);
    }

    public function test_at_risk_fires_when_under_twenty_percent_remains_and_not_overdue(): void
    {
        // 14-day stage ending Oct 17: 20% is 2.8 days. 7 days left is fine, 2 is not.
        $this->runOn('2026-10-10');
        $this->assertNotContains('peer_review:at_risk', $this->types());

        $this->runOn('2026-10-15');
        $this->assertContains('peer_review:at_risk', $this->types());
        $this->assertNotContains('peer_review:overdue', $this->types());
    }

    public function test_late_start_fires_after_two_days_of_waiting(): void
    {
        $this->manuscript->update(['stage' => 'initial_assessment']);
        StageSchedule::where('stage', 'peer_review')->update(['actual_start_date' => null]);

        $this->runOn('2026-10-05');
        $this->assertSame([], $this->types('peer_review'));

        $this->runOn('2026-10-06');
        $this->assertSame(['peer_review:late_start'], $this->types('peer_review'));
    }

    public function test_running_long_fires_past_one_and_a_quarter_times_the_ml_estimate(): void
    {
        // ML 14 days -> threshold 17.5 days from the Oct 4 start.
        $this->runOn('2026-10-21');
        $this->assertNotContains('peer_review:running_long', $this->types());

        $this->runOn('2026-10-22');
        $this->assertContains('peer_review:running_long', $this->types());
    }

    public function test_a_second_run_creates_no_duplicates_and_no_second_notification(): void
    {
        Notification::fake();

        $first = $this->runOn('2026-10-22');
        $count = ScheduleAlert::count();
        $second = $this->runOn('2026-10-22');
        $third = $this->runOn('2026-10-23');

        $this->assertGreaterThan(0, $first['created']);
        $this->assertSame(0, $second['created']);
        $this->assertSame(0, $third['created']);
        $this->assertSame($count, ScheduleAlert::count());
        Notification::assertSentToTimes($this->eic, ManuscriptNotification::class, $count);
    }

    public function test_alerts_resolve_when_the_stage_completes(): void
    {
        $this->runOn('2026-10-22');
        $this->assertNotEmpty($this->types('peer_review'));

        $this->finish('peer_review', '2026-10-22', 18.0);
        $this->start('revision', '2026-10-23');
        $this->runOn('2026-10-23');

        $this->assertSame([], $this->types('peer_review'));
        $this->assertGreaterThan(0, ScheduleAlert::whereNotNull('resolved_at')->where('stage', 'peer_review')->count());
    }

    public function test_alerts_resolve_when_the_condition_clears_and_can_fire_again(): void
    {
        $this->runOn('2026-10-20');
        $this->assertContains('peer_review:overdue', $this->types());

        // The EIC extends the stage; the schedule changes, the detector only follows it.
        $this->scheduler->adjust($this->manuscript, 'peer_review', 30, null, $this->eic, 'More time');
        $this->runOn('2026-10-20');
        $this->assertNotContains('peer_review:overdue', $this->types());

        $this->runOn('2026-11-10');
        $this->assertContains('peer_review:overdue', $this->types());
        $this->assertSame(2, ScheduleAlert::where('type', 'overdue')->count()); // the resolved one plus a new one
    }

    public function test_production_is_not_late_to_start_while_waiting_for_twg_endorsement(): void
    {
        $this->finish('peer_review', '2026-10-15', 11.0);
        $this->scheduler->skipStage($this->manuscript, 'revision');
        $this->manuscript->update(['stage' => 'twg_endorsement']);

        $this->runOn('2026-10-25');
        $this->assertSame([], $this->types('production'));

        // Once the manuscript is in production and still has not started, it is late.
        $this->manuscript->update(['stage' => 'production']);
        $this->runOn('2026-10-25');
        $this->assertContains('production:late_start', $this->types('production'));
    }

    public function test_a_rejected_manuscript_raises_nothing_and_its_alerts_resolve(): void
    {
        $this->runOn('2026-10-22');
        $this->assertNotEmpty($this->types());

        EditorialFeedback::create([
            'manuscript_id' => $this->manuscript->id, 'user_id' => $this->eic->id, 'role_type' => 'eic',
            'stage' => 'final_editorial_decision', 'recommendation' => 'reject', 'remarks' => 'Not suitable.',
        ]);
        $this->runOn('2026-10-23');

        $this->assertSame([], $this->types());
    }

    public function test_alerts_never_change_the_schedule_or_the_ml_rows(): void
    {
        $schedule = StageSchedule::orderBy('position')->get()->toArray();
        $ml       = MlPrediction::orderBy('id')->get()->toArray();

        $this->runOn('2026-11-30');

        $this->assertNotEmpty($this->types());
        $this->assertSame($schedule, StageSchedule::orderBy('position')->get()->toArray());
        $this->assertSame($ml, MlPrediction::orderBy('id')->get()->toArray());
    }

    public function test_a_manuscript_without_schedule_rows_is_ignored(): void
    {
        StageSchedule::where('manuscript_id', $this->manuscript->id)->delete();

        $totals = $this->runOn('2026-11-30');

        $this->assertSame(0, $totals['checked']);
        $this->assertSame(0, ScheduleAlert::count());
    }

    public function test_the_command_runs_and_is_scheduled_daily(): void
    {
        Carbon::setTestNow('2026-10-22 07:00:00');

        $this->artisan('timeline:check-delays')->expectsOutputToContain('new alerts')->assertExitCode(0);
        $this->assertGreaterThan(0, ScheduleAlert::count());

        $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command, 'timeline:check-delays'));
        $this->assertNotNull($event);
        $this->assertSame('0 7 * * *', $event->expression);
    }
}
