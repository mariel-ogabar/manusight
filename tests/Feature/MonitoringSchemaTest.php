<?php

namespace Tests\Feature;

use App\Enums\AuditEvent;
use App\Models\EditorialFeedback;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\ScheduleAdjustment;
use App\Models\ScheduleAlert;
use App\Models\ScheduleAlertRecipient;
use App\Models\ScheduleChangeRequest;
use App\Models\StageSchedule;
use App\Models\SubjectArea;
use App\Models\User;
use App\Models\WorkflowAuditLog;
use App\Services\AuditLogger;
use App\Services\TimelineScheduler;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Phase 2 of timeline monitoring: additive schema, models and the audit
 * dual-write. No monitoring behaviour is tested here (that is Phase 3+).
 */
class MonitoringSchemaTest extends TestCase
{
    use RefreshDatabase;

    private Manuscript $manuscript;
    private User $eic;
    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->eic    = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $this->author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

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
            'user_id' => $this->author->id,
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

    private function makeAlert(array $overrides = []): ScheduleAlert
    {
        return ScheduleAlert::create(array_merge([
            'manuscript_id' => $this->manuscript->id,
            'stage' => 'peer_review',
            'type' => ScheduleAlert::TYPE_OVERDUE,
            'message' => 'Peer Review is 2 days overdue.',
        ], $overrides));
    }

    public function test_new_tables_and_columns_exist(): void
    {
        foreach (['schedule_alert_recipients', 'workflow_audit_logs'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table {$table}");
        }

        $this->assertTrue(Schema::hasColumns('stage_schedules', [
            'status', 'status_changed_at', 'original_scheduled_end_date', 'original_scheduled_duration',
        ]));
        $this->assertTrue(Schema::hasColumns('schedule_alerts', [
            'priority', 'escalation_level', 'last_escalated_at', 'dedupe_key',
            'action_url', 'meta', 'resolution_type', 'resolved_by',
        ]));
        $this->assertTrue(Schema::hasColumns('schedule_alert_recipients', [
            'alert_id', 'user_id', 'role', 'state', 'notified_at', 'read_at', 'acknowledged_at', 'resolved_at',
        ]));
        $this->assertTrue(Schema::hasColumns('schedule_change_requests', [
            'type', 'extension_days', 'previous_end_date', 'new_end_date', 'requested_by_role',
        ]));
        $this->assertTrue(Schema::hasColumn('manuscripts', 'agreement_confirmed_at'));
    }

    public function test_workflow_audit_logs_has_exactly_the_spec_columns(): void
    {
        $columns = Schema::getColumnListing('workflow_audit_logs');
        sort($columns);

        $expected = [
            'id', 'manuscript_id', 'stage', 'event_type', 'previous_value',
            'new_value', 'performed_by', 'reason', 'created_at',
        ];
        sort($expected);

        $this->assertSame($expected, $columns);
    }

    public function test_the_october_3_tables_keep_their_original_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('schedule_adjustments', [
            'manuscript_id', 'stage', 'user_id', 'action', 'previous_duration', 'new_duration', 'reason',
        ]));
        $this->assertTrue(Schema::hasColumns('schedule_change_requests', ['proposed_duration', 'status', 'decided_by']));
        $this->assertTrue(Schema::hasColumns('schedule_alerts', ['manuscript_id', 'stage', 'type', 'message', 'resolved_at']));
    }

    public function test_alert_defaults_keep_existing_alert_creation_working(): void
    {
        $alert = $this->makeAlert()->fresh();

        $this->assertSame('warning', $alert->priority);
        $this->assertSame(0, $alert->escalation_level);
        $this->assertNull($alert->dedupe_key);
        $this->assertNull($alert->meta);
        $this->assertNull($alert->resolution_type);
    }

    public function test_dedupe_key_is_unique_while_open_and_released_on_resolve(): void
    {
        $key = $this->manuscript->id . ':peer_review:overdue:0';

        $first = $this->makeAlert(['dedupe_key' => $key]);

        try {
            $this->makeAlert(['dedupe_key' => $key]);
            $this->fail('A second open alert with the same dedupe key must be rejected.');
        } catch (QueryException $e) {
            $this->assertTrue(true);
        }

        $first->markResolved('auto');

        $first = $first->fresh();
        $this->assertNotNull($first->resolved_at);
        $this->assertSame('auto', $first->resolution_type);
        $this->assertNull($first->dedupe_key);

        // The condition returned: a fresh alert may use the same key again.
        $second = $this->makeAlert(['dedupe_key' => $key]);
        $this->assertSame($key, $second->fresh()->dedupe_key);
    }

    public function test_manual_resolution_records_who_resolved_it(): void
    {
        $alert = $this->makeAlert();
        $alert->markResolved('manual', $this->eic->id);

        $this->assertSame('manual', $alert->fresh()->resolution_type);
        $this->assertSame($this->eic->id, $alert->fresh()->resolved_by);
    }

    public function test_alert_meta_is_stored_as_json(): void
    {
        $alert = $this->makeAlert([
            'priority' => 'urgent',
            'action_url' => '/eic/manuscripts/1/stage',
            'meta' => ['days_overdue' => 2],
        ])->fresh();

        $this->assertSame(['days_overdue' => 2], $alert->meta);
        $this->assertSame('urgent', $alert->priority);
    }

    public function test_recipients_track_state_per_user_and_are_unique_per_alert(): void
    {
        $alert = $this->makeAlert();

        $recipient = ScheduleAlertRecipient::create([
            'alert_id' => $alert->id,
            'user_id' => $this->eic->id,
            'role' => 'eic',
        ])->fresh();

        $this->assertSame('unread', $recipient->state->value);
        $this->assertSame(1, $alert->recipients()->count());

        try {
            ScheduleAlertRecipient::create(['alert_id' => $alert->id, 'user_id' => $this->eic->id, 'role' => 'eic']);
            $this->fail('A user may have only one recipient row per alert.');
        } catch (QueryException $e) {
            $this->assertTrue(true);
        }

        // Another user's copy of the same alert has its own state.
        ScheduleAlertRecipient::create([
            'alert_id' => $alert->id,
            'user_id' => $this->author->id,
            'role' => 'author',
            'state' => 'acknowledged',
            'acknowledged_at' => now(),
        ]);
        $this->assertSame(2, $alert->recipients()->count());
        $this->assertSame(1, ScheduleAlertRecipient::where('user_id', $this->eic->id)->open()->count());
    }

    public function test_deleting_an_alert_or_manuscript_removes_its_recipients(): void
    {
        $alert = $this->makeAlert();
        ScheduleAlertRecipient::create(['alert_id' => $alert->id, 'user_id' => $this->eic->id, 'role' => 'eic']);

        $this->manuscript->delete();

        $this->assertSame(0, ScheduleAlert::count());
        $this->assertSame(0, ScheduleAlertRecipient::count());
    }

    public function test_extension_request_columns_default_to_a_duration_request(): void
    {
        $request = ScheduleChangeRequest::create([
            'manuscript_id' => $this->manuscript->id,
            'stage' => 'peer_review',
            'requested_by' => $this->eic->id,
            'proposed_duration' => 18,
            'reason' => 'Holiday week',
        ])->fresh();

        $this->assertSame(ScheduleChangeRequest::TYPE_DURATION, $request->type);
        $this->assertNull($request->extension_days);

        $extension = ScheduleChangeRequest::create([
            'manuscript_id' => $this->manuscript->id,
            'stage' => 'revision',
            'type' => ScheduleChangeRequest::TYPE_EXTENSION,
            'requested_by' => $this->author->id,
            'requested_by_role' => 'author',
            'proposed_duration' => 21,
            'extension_days' => 7,
            'previous_end_date' => '2026-10-17',
            'new_end_date' => '2026-10-24',
            'reason' => 'Need more time for experiments',
        ])->fresh();

        $this->assertSame(7, $extension->extension_days);
        $this->assertSame('2026-10-24', $extension->new_end_date->toDateString());
        $this->assertSame('author', $extension->requested_by_role);
    }

    public function test_stage_schedule_status_defaults_and_casts(): void
    {
        $row = StageSchedule::create([
            'manuscript_id' => $this->manuscript->id,
            'stage' => 'peer_review',
            'position' => 2,
            'scheduled_duration' => 14,
            'scheduled_start_date' => '2026-10-04',
            'scheduled_end_date' => '2026-10-17',
        ])->fresh();

        $this->assertSame('on_track', $row->status);
        $this->assertNull($row->status_changed_at);
        $this->assertNull($row->original_scheduled_end_date);

        $row->update([
            'status' => 'overdue',
            'status_changed_at' => now(),
            'original_scheduled_end_date' => '2026-10-17',
            'original_scheduled_duration' => 14,
        ]);

        $row = $row->fresh();
        $this->assertSame('2026-10-17', $row->original_scheduled_end_date->toDateString());
        $this->assertSame(14, $row->original_scheduled_duration);
        $this->assertNotNull($row->status_changed_at);
    }

    public function test_initialize_freezes_the_original_deadline_and_adjust_leaves_it_alone(): void
    {
        $scheduler = app(TimelineScheduler::class);
        $rows = $scheduler->initialize($this->manuscript);

        foreach ($rows as $row) {
            $row = $row->fresh();
            $this->assertSame($row->scheduled_duration, $row->original_scheduled_duration);
            $this->assertSame(
                $row->scheduled_end_date->toDateString(),
                $row->original_scheduled_end_date->toDateString()
            );
        }

        $before = $this->manuscript->stageSchedules()->where('stage', 'peer_review')->first();
        $originalEnd = $before->original_scheduled_end_date->toDateString();
        $originalDuration = $before->original_scheduled_duration;

        $scheduler->adjust($this->manuscript, 'peer_review', $before->scheduled_duration + 4, null, $this->eic, 'More time');

        $after = $before->fresh();
        $this->assertNotSame($originalEnd, $after->scheduled_end_date->toDateString());
        $this->assertSame($originalEnd, $after->original_scheduled_end_date->toDateString());
        $this->assertSame($originalDuration, $after->original_scheduled_duration);
    }

    public function test_workflow_audit_log_is_append_only_json_and_survives_user_deletion(): void
    {
        $log = app(AuditLogger::class)->record(
            $this->manuscript,
            'peer_review',
            AuditEvent::EXTENSION_REQUESTED,
            ['end' => '2026-10-17'],
            ['end' => '2026-10-24'],
            $this->eic,
            'Reviewer needs more time',
        )->fresh();

        $this->assertSame('EXTENSION_REQUESTED', $log->event_type);
        $this->assertSame(AuditEvent::EXTENSION_REQUESTED, $log->event());
        $this->assertSame(['end' => '2026-10-17'], $log->previous_value);
        $this->assertSame(['end' => '2026-10-24'], $log->new_value);
        $this->assertNotNull($log->created_at);
        $this->assertFalse(Schema::hasColumn('workflow_audit_logs', 'updated_at'));

        $this->eic->forceDelete();
        $this->assertNull($log->fresh()->performed_by);

        $this->assertSame(1, $this->manuscript->workflowAuditLogs()->count());
    }

    public function test_system_events_can_be_logged_without_a_user(): void
    {
        $log = app(AuditLogger::class)->record($this->manuscript->id, null, AuditEvent::ALERT_CREATED);

        $this->assertNull($log->fresh()->performed_by);
        $this->assertNull($log->fresh()->stage);
    }

    public function test_audit_event_enum_has_the_spec_events_plus_withdrawn(): void
    {
        // 18 spec events plus WITHDRAWN (UC28 Withdraw Manuscript).
        $this->assertCount(19, AuditEvent::cases());
        $this->assertSame(AuditEvent::LOCKED, AuditEvent::fromScheduleAction('lock'));
        $this->assertSame(AuditEvent::UNLOCKED, AuditEvent::fromScheduleAction('unlock'));
        $this->assertSame(AuditEvent::ML_UPDATE_ACCEPTED, AuditEvent::fromScheduleAction('apply_ml'));
        $this->assertSame(AuditEvent::ML_UPDATE_REJECTED, AuditEvent::fromScheduleAction('keep_schedule'));
        $this->assertSame(AuditEvent::MANUALLY_ADJUSTED, AuditEvent::fromScheduleAction('manual_adjust'));
        $this->assertSame(AuditEvent::MANUALLY_ADJUSTED, AuditEvent::fromScheduleAction('cascade_shift'));
    }

    public function test_scheduler_audit_is_dual_written(): void
    {
        $scheduler = app(TimelineScheduler::class);
        $scheduler->initialize($this->manuscript);

        $scheduler->lock($this->manuscript, 'peer_review', $this->eic);
        $scheduler->unlock($this->manuscript, 'peer_review', $this->eic);

        $adjustments = ScheduleAdjustment::where('manuscript_id', $this->manuscript->id)->count();
        // initialize() also writes SCHEDULE_CREATED (Phase 6); only the mirrored adjustments are compared here.
        $logs = WorkflowAuditLog::where('manuscript_id', $this->manuscript->id)
            ->where('event_type', '!=', 'SCHEDULE_CREATED')->orderBy('id')->get();

        $this->assertGreaterThanOrEqual(2, $adjustments);
        $this->assertSame($adjustments, $logs->count(), 'Every schedule_adjustments row must be mirrored.');
        $this->assertSame(['LOCKED', 'UNLOCKED'], $logs->pluck('event_type')->take(2)->all());
        $this->assertSame($this->eic->id, $logs->first()->performed_by);
    }

    public function test_existing_adjustments_are_backfilled_into_the_audit_log(): void
    {
        ScheduleAdjustment::create([
            'manuscript_id' => $this->manuscript->id,
            'stage' => 'peer_review',
            'user_id' => $this->eic->id,
            'action' => ScheduleAdjustment::ACTION_APPLY_ML,
            'previous_duration' => 14,
            'new_duration' => 11,
            'previous_end' => '2026-10-17',
            'new_end' => '2026-10-14',
            'reason' => 'Apply ML',
        ]);
        ScheduleAdjustment::create([
            'manuscript_id' => $this->manuscript->id,
            'stage' => 'peer_review',
            'user_id' => null,
            'action' => ScheduleAdjustment::ACTION_CASCADE_SHIFT,
            'previous_duration' => 5,
            'new_duration' => 5,
        ]);

        DB::table('workflow_audit_logs')->delete();

        // Find the migration by name pattern so the test does not depend on its timestamp.
        $files = glob(database_path('migrations') . DIRECTORY_SEPARATOR . '*_create_workflow_audit_logs_table.php');
        $this->assertCount(1, $files, 'Expected exactly one create_workflow_audit_logs_table migration file.');
        $migration = require $files[0];
        $this->assertSame(2, $migration->backfillAuditLogs());

        $logs = WorkflowAuditLog::orderBy('id')->get();
        $this->assertSame(['ML_UPDATE_ACCEPTED', 'MANUALLY_ADJUSTED'], $logs->pluck('event_type')->all());
        $this->assertSame(14, $logs[0]->previous_value['duration']);
        $this->assertSame(11, $logs[0]->new_value['duration']);
        $this->assertSame('apply_ml', $logs[0]->new_value['action']);
        $this->assertSame('cascade_shift', $logs[1]->new_value['action']);
        $this->assertSame($this->eic->id, $logs[0]->performed_by);
        $this->assertNull($logs[1]->performed_by);
    }

    public function test_agreement_confirmed_at_is_fillable_and_cast(): void
    {
        $this->manuscript->update(['agreement_confirmed_at' => '2026-10-04 09:30:00']);

        $this->assertSame('2026-10-04 09:30:00', $this->manuscript->fresh()->agreement_confirmed_at->format('Y-m-d H:i:s'));
    }

    public function test_store_agreement_stamps_agreement_confirmed_at(): void
    {
        $this->manuscript->update(['stage' => 'initial_assessment']);

        EditorialFeedback::create([
            'manuscript_id' => $this->manuscript->id,
            'user_id' => $this->eic->id,
            'role_type' => 'eic',
            'stage' => 'initial_assessment',
            'recommendation' => 'approve',
            'remarks' => 'Looks good.',
        ]);

        $this->assertNull($this->manuscript->fresh()->agreement_confirmed_at);

        $this->actingAs($this->author)
            ->post(route('author.manuscripts.agreement.store', $this->manuscript), [
                'agree_terms' => '1',
                'license' => 'CC BY 4.0',
            ])
            ->assertRedirect();

        $fresh = $this->manuscript->fresh();
        $this->assertSame('peer_review', $fresh->stage);
        $this->assertNotNull($fresh->agreement_confirmed_at);
    }

    public function test_deleting_a_manuscript_cascades_to_the_audit_log(): void
    {
        app(AuditLogger::class)->record($this->manuscript, 'peer_review', AuditEvent::STAGE_COMPLETED);

        $this->manuscript->delete();

        $this->assertSame(0, WorkflowAuditLog::count());
    }
}
