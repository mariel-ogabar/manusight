<?php

namespace Tests\Feature;

use App\Enums\AlertPriority;
use App\Enums\AlertType;
use App\Models\EditorialFeedback;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\ScheduleAlert;
use App\Models\ScheduleAlertRecipient;
use App\Models\StageSchedule;
use App\Models\SubjectArea;
use App\Models\User;
use App\Models\WorkflowAuditLog;
use App\Notifications\ManuscriptNotification;
use App\Services\Alerts\AlertService;
use App\Services\Monitoring\StageMonitor;
use App\Services\TimelineScheduler;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Phase 4: alert engine. Schedule from setUp (start Oct 1, ML 3/14/7/5/2):
 *   initial_assessment Oct 1-3, peer_review Oct 4-17, revision Oct 18-24,
 *   production Oct 25-29, publication Oct 30-31. Peer review is running.
 */
class AlertEngineTest extends TestCase
{
    use RefreshDatabase;

    private Manuscript $m;
    private User $eic;
    private User $editor;
    private User $author;
    private User $director;
    private TimelineScheduler $scheduler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->scheduler = app(TimelineScheduler::class);

        $this->eic      = $this->user('eic');
        $this->editor   = $this->user('editor');
        $this->author   = $this->user('author');
        $this->director = $this->user('publication_director');

        $journal = Journal::create([
            'title' => 'Journal of Biology', 'abbreviation' => 'JOB-' . uniqid(), 'acronym' => 'JOB',
            'description' => 'Test journal.', 'ref_prefix' => 'JOB', 'ref_year' => (string) now()->year,
            'ref_digits' => 4, 'eic_id' => $this->eic->id, 'is_active' => true,
        ]);

        $this->m = Manuscript::create([
            'user_id' => $this->author->id, 'journal_id' => $journal->id, 'reference_no' => 'JOB-' . uniqid(),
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

        // Workflow hooks raise alerts at the real clock; these tests drive their own dates.
        ScheduleAlert::query()->delete();
        AuditNoise::clear();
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

    private function runOn(string $date): array
    {
        Carbon::setTestNow(CarbonImmutable::parse($date)->setTime(7, 0));
        $this->m->unsetRelation('stageSchedules');

        return app(StageMonitor::class)->run();
    }

    private function alert(string $stage, AlertType $type): ?ScheduleAlert
    {
        return ScheduleAlert::where('manuscript_id', $this->m->id)->where('stage', $stage)->where('type', $type->value)->latest('id')->first();
    }

    /** Notifications this user got for one alert. */
    private function sentFor(User $user, ?ScheduleAlert $alert): int
    {
        return Notification::sent($user, ManuscriptNotification::class)
            ->filter(fn ($n) => $alert && $n->alertId === $alert->id)->count();
    }

    private function totalSent(): int
    {
        return User::all()->sum(fn ($u) => Notification::sent($u, ManuscriptNotification::class)->count());
    }

    // ---- Raising, recipients, priority ---------------------------------

    public function test_overdue_creates_one_alert_for_the_responsible_role_and_the_eic(): void
    {
        Notification::fake();
        $this->runOn('2026-10-18');

        $alert = $this->alert('peer_review', AlertType::OVERDUE);
        $this->assertNotNull($alert);
        $this->assertEqualsCanonicalizing(
            [$this->editor->id, $this->eic->id],
            $alert->recipients()->pluck('user_id')->all(),
        );
        $this->assertSame(1, $this->sentFor($this->editor, $alert));
        $this->assertSame(1, $this->sentFor($this->eic, $alert));
        $this->assertSame(0, $this->sentFor($this->author, $alert), 'the author is not an overdue peer-review recipient');
        $this->assertSame('urgent', $alert->priority);
        $this->assertDatabaseHas('workflow_audit_logs', ['manuscript_id' => $this->m->id, 'event_type' => 'ALERT_CREATED']);
        $this->assertDatabaseHas('workflow_audit_logs', ['manuscript_id' => $this->m->id, 'event_type' => 'STAGE_OVERDUE']);
    }

    public function test_a_repeat_run_on_the_same_day_creates_nothing_and_notifies_nobody(): void
    {
        Notification::fake();
        $this->runOn('2026-10-18');
        $alerts = ScheduleAlert::count();
        $sent   = $this->totalSent();

        $again = $this->runOn('2026-10-18');

        $this->assertSame(0, $again['created']);
        $this->assertSame($alerts, ScheduleAlert::count());
        $this->assertSame($sent, $this->totalSent());
    }

    public function test_notification_channels_follow_the_priority(): void
    {
        $u = $this->author;

        $this->assertSame(['database'], (new ManuscriptNotification('m', 'u', 'l', AlertPriority::INFO))->via($u));
        $this->assertSame(['database', 'mail'], (new ManuscriptNotification('m', 'u', 'l', AlertPriority::WARNING))->via($u));
        $this->assertSame(['database', 'mail'], (new ManuscriptNotification('m', 'u', 'l', AlertPriority::URGENT))->via($u));
        // Existing two- and three-argument call sites are untouched.
        $this->assertSame(['database', 'mail'], (new ManuscriptNotification('m', 'u'))->via($u));
        $this->assertSame(['message' => 'm', 'url' => 'u'], (new ManuscriptNotification('m', 'u'))->toArray($u));
    }

    public function test_blocked_by_the_author_agreement_alerts_the_author(): void
    {
        StageSchedule::where('manuscript_id', $this->m->id)->where('stage', 'peer_review')->update(['actual_start_date' => null]);
        $this->m->update(['stage' => 'initial_assessment', 'assigned_editor_id' => null, 'agreement_confirmed_at' => null]);
        EditorialFeedback::create([
            'manuscript_id' => $this->m->id, 'user_id' => $this->eic->id, 'role_type' => 'eic',
            'recommendation' => 'approve', 'remarks' => 'Approved.',
        ]);

        Notification::fake();
        $this->runOn('2026-10-05');

        $alert = $this->alert('peer_review', AlertType::AGREEMENT_PENDING);
        $this->assertNotNull($alert);
        $this->assertSame([$this->author->id], $alert->recipients()->pluck('user_id')->all());
        $this->assertNull($this->alert('peer_review', AlertType::OVERDUE), 'blocked is never overdue');
        $this->assertSame(1, $this->sentFor($this->author, $alert));
    }

    // ---- Escalation ladder ---------------------------------------------

    public function test_the_overdue_alert_climbs_the_ladder_and_notifies_only_when_the_level_rises(): void
    {
        Notification::fake();

        $this->runOn('2026-10-18'); // 1 day: reminder level
        $alert = $this->alert('peer_review', AlertType::OVERDUE);
        $this->assertSame(1, $alert->fresh()->escalation_level);
        $this->assertSame(1, $this->sentFor($this->editor, $alert));

        $this->runOn('2026-10-19'); // 2 days: still level 1
        $this->assertSame(1, $this->sentFor($this->editor, $alert));

        $this->runOn('2026-10-20'); // 3 days: editor and EIC level
        $this->assertSame(2, $alert->fresh()->escalation_level);
        $this->assertSame(2, $this->sentFor($this->editor, $alert));
        $this->assertSame(2, $this->sentFor($this->eic, $alert));
        $this->assertSame(0, $this->sentFor($this->director, $alert));
        $this->assertDatabaseHas('workflow_audit_logs', ['manuscript_id' => $this->m->id, 'event_type' => 'STAGE_ESCALATED']);

        $this->runOn('2026-10-20'); // same day again: nothing
        $this->assertSame(2, $this->sentFor($this->editor, $alert));

        $this->runOn('2026-10-22'); // 5 days: publication director joins, critical
        $fresh = $alert->fresh();
        $this->assertSame(3, $fresh->escalation_level);
        $this->assertSame('critical', $fresh->priority);
        $this->assertStringEndsWith(':overdue:3', $fresh->dedupe_key);
        $this->assertSame(1, $this->sentFor($this->director, $alert));
        $this->assertSame(1, ScheduleAlert::where('stage', 'peer_review')->where('type', 'overdue')->count(), 'one alert, not one per level');
    }

    public function test_a_silent_reviewer_alerts_the_editor_and_escalates_with_days_late(): void
    {
        $reviewer = $this->user('reviewer');
        DB::table('manuscript_reviewer')->insert([
            'manuscript_id' => $this->m->id, 'reviewer_id' => $reviewer->id, 'round' => 1, 'status' => 'invited',
            'response_due_date' => '2026-10-06', 'review_due_date' => '2026-10-16',
        ]);

        Notification::fake();
        $this->runOn('2026-10-08'); // 2 days late

        $alert = $this->alert('peer_review', AlertType::REVIEWER_NO_RESPONSE);
        $this->assertNotNull($alert);
        $this->assertSame([$this->editor->id], $alert->recipients()->pluck('user_id')->all());
        $this->assertSame(1, $alert->escalation_level);

        $this->runOn('2026-10-09'); // 3 days late: the EIC joins
        $this->assertSame(2, $alert->fresh()->escalation_level);
        $this->assertSame(1, $this->sentFor($this->eic, $alert));
    }

    // ---- Resolve --------------------------------------------------------

    public function test_alerts_resolve_automatically_when_the_stage_completes(): void
    {
        $this->runOn('2026-10-18');
        $alert = $this->alert('peer_review', AlertType::OVERDUE);
        $this->assertNull($alert->resolved_at);

        $this->scheduler->markCompleted($this->m, 'peer_review', CarbonImmutable::parse('2026-10-18'), 14.0);

        $alert->refresh();
        $this->assertNotNull($alert->resolved_at);
        $this->assertSame('auto', $alert->resolution_type);
        $this->assertNull($alert->dedupe_key, 'the key is released so the condition can alert again');
        $this->assertSame(0, $alert->recipients()->whereNull('resolved_at')->count());
        $this->assertDatabaseHas('workflow_audit_logs', ['manuscript_id' => $this->m->id, 'event_type' => 'ALERT_RESOLVED']);
    }

    // ---- Lifecycle endpoints -------------------------------------------

    public function test_only_the_recipient_can_act_on_their_own_alert_row(): void
    {
        $this->runOn('2026-10-18');
        $alert = $this->alert('peer_review', AlertType::OVERDUE);
        $editorRow = $alert->recipients()->where('user_id', $this->editor->id)->first();

        $this->actingAs($this->author)->post(route('alerts.acknowledge', $editorRow))->assertForbidden();
        $this->assertSame('unread', $editorRow->fresh()->state->value);

        $this->actingAs($this->editor)->post(route('alerts.read', $editorRow))->assertRedirect();
        $this->assertSame('read', $editorRow->fresh()->state->value);

        $this->actingAs($this->editor)->post(route('alerts.acknowledge', $editorRow))->assertRedirect();
        $this->assertSame('acknowledged', $editorRow->fresh()->state->value);
        $this->assertNotNull($editorRow->fresh()->acknowledged_at);
        $this->assertDatabaseHas('workflow_audit_logs', ['manuscript_id' => $this->m->id, 'event_type' => 'ALERT_ACKNOWLEDGED']);

        // The EIC's own copy is untouched.
        $this->assertSame('unread', $alert->recipients()->where('user_id', $this->eic->id)->first()->state->value);

        // States never move backwards.
        $this->actingAs($this->editor)->post(route('alerts.read', $editorRow));
        $this->assertSame('acknowledged', $editorRow->fresh()->state->value);
    }

    public function test_resolve_is_refused_with_422_while_the_condition_still_exists(): void
    {
        $this->runOn('2026-10-18');
        $row = $this->alert('peer_review', AlertType::OVERDUE)->recipients()->where('user_id', $this->editor->id)->first();

        $this->actingAs($this->editor)->postJson(route('alerts.resolve', $row))->assertStatus(422);

        $this->assertSame('unread', $row->fresh()->state->value);
        $this->assertNull($row->alert->fresh()->resolved_at);
    }

    public function test_resolve_works_once_the_condition_no_longer_exists(): void
    {
        // Extension requests are raised outside the monitor, so nothing re-reports them.
        $alert = app(AlertService::class)->raise($this->m, 'peer_review', AlertType::EXTENSION_REQUESTED, 'An extension was requested.', ['role' => 'eic']);
        $row   = $alert->recipients()->where('user_id', $this->eic->id)->first();

        $this->actingAs($this->eic)->postJson(route('alerts.resolve', $row))->assertOk()->assertJson(['state' => 'resolved']);

        $this->assertSame('resolved', $row->fresh()->state->value);
        $alert->refresh();
        $this->assertSame('manual', $alert->resolution_type);
        $this->assertSame($this->eic->id, $alert->resolved_by);
    }

    public function test_opening_an_alert_notification_marks_the_alert_read(): void
    {
        $this->runOn('2026-10-18');
        $alert = $this->alert('peer_review', AlertType::OVERDUE);
        $row   = $alert->recipients()->where('user_id', $this->editor->id)->first();
        $note  = $this->editor->notifications()->where('data->alert_id', $alert->id)->first();

        $this->assertNotNull($note, 'the database notification carries the alert id');
        $this->actingAs($this->editor)->get(route('notifications.redirect', $note->id));

        $this->assertSame('read', $row->fresh()->state->value);
        $this->actingAs($this->editor)->get(route('notifications.index'))->assertOk()->assertSee('Acknowledge');
    }

    // ---- ML alert -------------------------------------------------------

    public function test_a_longer_ml_estimate_raises_one_timeline_risk_alert_and_keep_resolves_it(): void
    {
        Notification::fake();

        MlPrediction::where('manuscript_id', $this->m->id)->where('stage', 'peer_review')->first()->update([
            'predicted_days' => 18, 'model_version' => 'test_recalc', 'input_features' => ['current_prediction_inputs' => []],
        ]);

        $alert = $this->alert('peer_review', AlertType::ML_TIMELINE_RISK);
        $this->assertNotNull($alert);
        $this->assertSame([$this->eic->id], $alert->recipients()->pluck('user_id')->all());
        $this->assertSame(1, $this->sentFor($this->eic, $alert));
        $this->assertTrue(
            Notification::sent($this->eic, ManuscriptNotification::class)->every(fn ($n) => $n->alertId !== null),
            'the observer no longer sends its own duplicate message',
        );

        $this->scheduler->keepSchedule($this->m, 'peer_review', $this->eic);

        $this->assertNotNull($alert->fresh()->resolved_at);
        $this->assertSame(14, StageSchedule::where('manuscript_id', $this->m->id)->where('stage', 'peer_review')->value('scheduled_duration'));
    }

    public function test_a_shorter_ml_estimate_raises_an_updated_estimate_alert(): void
    {
        MlPrediction::where('manuscript_id', $this->m->id)->where('stage', 'peer_review')->first()->update([
            'predicted_days' => 11, 'model_version' => 'test_recalc', 'input_features' => ['current_prediction_inputs' => []],
        ]);

        $alert = $this->alert('peer_review', AlertType::ML_ESTIMATE_UPDATED);
        $this->assertNotNull($alert);
        $this->assertNull($this->alert('peer_review', AlertType::ML_TIMELINE_RISK));
        $this->assertSame('warning', $alert->priority);
    }

    // ---- Rollout guard --------------------------------------------------

    public function test_with_notifications_off_alerts_are_recorded_and_sent_later(): void
    {
        Notification::fake();
        config(['timeline.notify' => false]);
        $this->runOn('2026-10-18');

        $this->assertGreaterThan(0, ScheduleAlert::count());
        $this->assertSame(0, $this->totalSent());
        $this->assertGreaterThan(0, ScheduleAlertRecipient::whereNull('notified_at')->count());

        config(['timeline.notify' => true]);
        $this->runOn('2026-10-18');
        $sent = $this->totalSent();

        $this->assertGreaterThan(0, $sent);
        $this->assertSame(0, ScheduleAlertRecipient::whereNull('notified_at')->count());

        $this->runOn('2026-10-18');
        $this->assertSame($sent, $this->totalSent(), 'nothing is sent twice');
    }

    public function test_the_per_run_cap_spreads_notifications_over_several_runs(): void
    {
        Notification::fake();
        config(['timeline.max_notifications_per_run' => 1]);

        $this->runOn('2026-10-18');
        $this->assertSame(1, $this->totalSent());
        $this->assertGreaterThan(0, ScheduleAlertRecipient::whereNull('notified_at')->count(), 'the rest is held back, not lost');

        for ($i = 0; $i < 20 && ScheduleAlertRecipient::whereNull('notified_at')->exists(); $i++) {
            $before = $this->totalSent();
            $this->runOn('2026-10-18');
            $this->assertLessThanOrEqual(1, $this->totalSent() - $before);
        }

        $this->assertSame(0, ScheduleAlertRecipient::whereNull('notified_at')->count());
    }

    public function test_adopt_backlog_records_alerts_without_notifying_anyone(): void
    {
        Notification::fake();
        Carbon::setTestNow(CarbonImmutable::parse('2026-10-18')->setTime(7, 0));

        $this->artisan('timeline:adopt-backlog')->expectsOutputToContain('Nobody was notified')->assertExitCode(0);

        $this->assertGreaterThan(0, ScheduleAlert::count());
        $this->assertSame(0, $this->totalSent());
        $this->assertSame(0, ScheduleAlertRecipient::whereNull('notified_at')->count());

        $this->runOn('2026-10-18');
        $this->assertSame(0, $this->totalSent(), 'the adopted alerts are not announced by the next run');
    }

    // ---- Retired duplicate path ----------------------------------------

    public function test_revision_deadline_reminders_come_once_per_level_not_daily(): void
    {
        $this->scheduler->markCompleted($this->m, 'peer_review', CarbonImmutable::parse('2026-10-10'), 6.0);
        $this->scheduler->markStarted($this->m, 'revision', CarbonImmutable::parse('2026-10-11'));
        $this->m->update(['stage' => 'revision']);
        EditorialFeedback::create([
            'manuscript_id' => $this->m->id, 'user_id' => $this->eic->id, 'role_type' => 'eic',
            'recommendation' => 'revision', 'remarks' => 'Please revise.', 'deadline' => '2026-10-15',
        ]);
        ScheduleAlert::query()->delete();

        Notification::fake();
        $this->runOn('2026-10-16');
        $alert = $this->alert('revision', AlertType::OVERDUE);
        $this->assertNotNull($alert);
        $this->assertSame(1, $this->sentFor($this->author, $alert));

        $this->runOn('2026-10-16');
        $this->runOn('2026-10-17'); // two days overdue: same level
        $this->assertSame(1, $this->sentFor($this->author, $alert), 'no daily repeat');

        $this->runOn('2026-10-18'); // three days: next level
        $this->assertSame(2, $this->sentFor($this->author, $alert));
    }

    public function test_the_old_daily_deadline_command_is_no_longer_scheduled(): void
    {
        $commands = collect(app(Schedule::class)->events())->map(fn ($e) => $e->command)->implode("\n");

        $this->assertStringNotContainsString('manuscripts:check-deadlines', $commands);
        $this->assertStringContainsString('timeline:monitor', $commands);
    }
}

/** Test-only helper: drop audit rows written while building the fixture. */
final class AuditNoise
{
    public static function clear(): void
    {
        WorkflowAuditLog::query()->delete();
    }
}
