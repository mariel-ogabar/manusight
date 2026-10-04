<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\ScheduleAlert;
use App\Models\StageSchedule;
use App\Models\SubjectArea;
use App\Models\User;
use App\Notifications\ManuscriptNotification;
use App\Services\Monitoring\StageMonitor;
use App\Services\TimelineScheduler;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Phase 3: status cache, timeline:monitor, event hooks and the reviewer reminder. */
class StageMonitorTest extends TestCase
{
    use RefreshDatabase;

    private Manuscript $m;
    private User $eic;
    private User $editor;
    private TimelineScheduler $scheduler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->scheduler = app(TimelineScheduler::class);

        $this->eic    = $this->user('eic');
        $this->editor = $this->user('editor');
        $author       = $this->user('author');

        $journal = Journal::create([
            'title' => 'Journal of Biology', 'abbreviation' => 'JOB-' . uniqid(), 'acronym' => 'JOB',
            'description' => 'Test journal.', 'ref_prefix' => 'JOB', 'ref_year' => (string) now()->year,
            'ref_digits' => 4, 'eic_id' => $this->eic->id, 'is_active' => true,
        ]);

        $this->m = Manuscript::create([
            'user_id' => $author->id, 'journal_id' => $journal->id, 'reference_no' => 'JOB-' . uniqid(),
            'title' => 'A Study', 'abstract' => 'Abstract.', 'subject_area_id' => SubjectArea::create(['name' => 'Biology'])->id,
            'page_count' => 10, 'stage' => 'peer_review', 'assigned_editor_id' => $this->editor->id,
        ]);

        foreach (array_keys(StageSchedule::STAGES) as $i => $stage) {
            MlPrediction::create([
                'manuscript_id' => $this->m->id, 'stage' => $stage, 'model_version' => 'test_v1',
                'predicted_days' => [3, 14, 7, 5, 2][$i], 'predicted_at' => now(),
            ]);
        }

        $this->scheduler->initialize($this->m, CarbonImmutable::parse('2026-10-01'));
        $this->scheduler->markStarted($this->m, 'initial_assessment', CarbonImmutable::parse('2026-10-01'));
        $this->scheduler->markCompleted($this->m, 'initial_assessment', CarbonImmutable::parse('2026-10-03'), 2.0);
        $this->scheduler->markStarted($this->m, 'peer_review', CarbonImmutable::parse('2026-10-04'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $role): User
    {
        $u = User::create([
            'first_name' => ucfirst($role), 'last_name' => 'Test', 'email' => "$role-" . uniqid() . '@manusight.test',
            'password' => Hash::make('Demo1234!'), 'email_verified_at' => now(),
        ]);
        $u->assignRole($role);

        return $u;
    }

    private function cachedStatus(string $stage): ?string
    {
        return StageSchedule::where('manuscript_id', $this->m->id)->where('stage', $stage)->value('status');
    }

    public function test_hooks_cache_the_status_when_a_stage_starts_and_completes(): void
    {
        // setUp ran markCompleted / markStarted, each of which refreshes.
        $this->assertSame('completed', $this->cachedStatus('initial_assessment'));
        $this->assertNotNull($this->cachedStatus('peer_review'));

        $this->scheduler->markCompleted($this->m, 'peer_review', CarbonImmutable::parse('2026-10-12'), 8.0);
        $this->assertSame('completed', $this->cachedStatus('peer_review'));
    }

    public function test_monitor_run_caches_statuses_and_only_stamps_changes(): void
    {
        Carbon::setTestNow('2026-10-20 09:00:00');
        $monitor = app(StageMonitor::class);

        $first = $monitor->run();
        $this->assertSame('overdue', $this->cachedStatus('peer_review'));
        $this->assertGreaterThan(0, $first['status_changes']);

        $changedAt = (string) StageSchedule::where('manuscript_id', $this->m->id)->where('stage', 'peer_review')->value('status_changed_at');
        Carbon::setTestNow('2026-10-20 10:00:00');

        $second = $monitor->run();
        $this->assertSame(0, $second['status_changes']);
        $this->assertSame(
            $changedAt,
            (string) StageSchedule::where('manuscript_id', $this->m->id)->where('stage', 'peer_review')->value('status_changed_at')
        );
    }

    public function test_monitor_never_changes_dates_durations_or_updated_at(): void
    {
        $dates = fn () => StageSchedule::orderBy('position')->get()
            ->map(fn ($r) => array_map('strval', $r->only(['scheduled_start_date', 'scheduled_end_date', 'scheduled_duration', 'ml_estimated_duration', 'updated_at'])))
            ->toArray();
        $before = $dates();

        Carbon::setTestNow('2026-11-30 07:00:00');
        app(StageMonitor::class)->run();

        $this->assertSame($before, $dates());
    }

    public function test_monitor_also_runs_the_delay_detector_alerts(): void
    {
        Notification::fake();
        Carbon::setTestNow('2026-10-20 09:00:00');

        $t = app(StageMonitor::class)->run();

        $this->assertGreaterThan(0, $t['created']);
        $this->assertTrue(ScheduleAlert::unresolved()->where('type', 'overdue')->exists());
        Notification::assertSentTo($this->eic, ManuscriptNotification::class);
    }

    public function test_the_monitor_command_runs_and_is_scheduled_hourly(): void
    {
        Carbon::setTestNow('2026-10-20 09:00:00');

        $this->artisan('timeline:monitor')->expectsOutputToContain('status changes')->assertExitCode(0);

        $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command, 'timeline:monitor'));
        $this->assertNotNull($event);
        $this->assertSame('0 * * * *', $event->expression);
    }

    public function test_a_pending_ml_estimate_is_evaluated_immediately_by_the_observer(): void
    {
        $prediction = MlPrediction::where('manuscript_id', $this->m->id)->where('stage', 'peer_review')->first();

        $prediction->update([
            'predicted_days' => 18, 'model_version' => 'test_recalc',
            'input_features' => ['current_prediction_inputs' => []],
        ]);

        $row = StageSchedule::where('manuscript_id', $this->m->id)->where('stage', 'peer_review')->first();
        $this->assertTrue((bool) $row->ml_update_pending);
        $this->assertNotNull($row->status, 'status was refreshed without waiting for the monitor');
        $this->assertSame(14, $row->scheduled_duration, 'the schedule itself is untouched');
    }

    // ---- Reviewer reminder -------------------------------------------

    private function invite(string $status = 'invited'): User
    {
        $reviewer = $this->user('reviewer');
        DB::table('manuscript_reviewer')->insert([
            'manuscript_id' => $this->m->id, 'reviewer_id' => $reviewer->id, 'round' => 1, 'status' => $status,
            'response_due_date' => '2026-10-06', 'review_due_date' => '2026-10-16',
        ]);

        return $reviewer;
    }

    public function test_the_editor_can_remind_a_silent_reviewer_once_per_cooldown(): void
    {
        Notification::fake();
        Cache::flush();
        $reviewer = $this->invite();
        $url = route('editor.manuscripts.remind-reviewer', [$this->m, $reviewer]);

        $this->actingAs($this->editor)->post($url)->assertSessionHas('success');
        Notification::assertSentToTimes($reviewer, ManuscriptNotification::class, 1);

        $this->actingAs($this->editor)->post($url)->assertSessionHas('error');
        Notification::assertSentToTimes($reviewer, ManuscriptNotification::class, 1);

        Carbon::setTestNow(now()->addHours(25));
        $this->actingAs($this->editor)->post($url)->assertSessionHas('success');
        Notification::assertSentToTimes($reviewer, ManuscriptNotification::class, 2);
    }

    public function test_only_the_assigned_editor_can_send_a_reminder_and_only_for_pending_invitations(): void
    {
        Notification::fake();
        Cache::flush();
        $reviewer = $this->invite();
        $url = route('editor.manuscripts.remind-reviewer', [$this->m, $reviewer]);

        $this->actingAs($this->user('editor'))->post($url)->assertForbidden();

        $accepted = $this->invite('in_progress');
        $this->actingAs($this->editor)
            ->post(route('editor.manuscripts.remind-reviewer', [$this->m, $accepted]))
            ->assertSessionHas('error');
        Notification::assertNothingSent();
    }
}
