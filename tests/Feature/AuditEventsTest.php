<?php

namespace Tests\Feature;

use App\Enums\AuditEvent;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\StageSchedule;
use App\Models\SubjectArea;
use App\Models\User;
use App\Models\WorkflowAuditLog;
use App\Services\TimelineScheduler;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Phase 6: the audit events that had no emitter yet (SCHEDULE_CREATED,
 * STAGE_COMPLETED, ML_ESTIMATE_CREATED / UPDATED), plus a guard that every
 * one of the 18 spec events has an emitter somewhere in app/.
 */
class AuditEventsTest extends TestCase
{
    use RefreshDatabase;

    private Manuscript $manuscript;
    private User $eic;
    private TimelineScheduler $scheduler;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->seed(RoleSeeder::class);
        $this->scheduler = app(TimelineScheduler::class);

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
    }

    private function logs(string $event)
    {
        return WorkflowAuditLog::where('manuscript_id', $this->manuscript->id)->where('event_type', $event);
    }

    private function estimate(string $stage, float $days, string $version = 'test_v1'): MlPrediction
    {
        return MlPrediction::create([
            'manuscript_id' => $this->manuscript->id, 'stage' => $stage, 'model_version' => $version,
            'predicted_days' => $days, 'predicted_at' => now(),
        ]);
    }

    // ------------------------------------------------------------ SCHEDULE_CREATED

    public function test_initialize_writes_one_schedule_created_event_and_is_idempotent(): void
    {
        $this->estimate('peer_review', 14);

        $this->scheduler->initialize($this->manuscript, CarbonImmutable::parse('2026-10-01'));
        $this->scheduler->initialize($this->manuscript, CarbonImmutable::parse('2026-10-01'));

        $log = $this->logs('SCHEDULE_CREATED')->firstOrFail();
        $this->assertSame(1, $this->logs('SCHEDULE_CREATED')->count());
        $this->assertNull($log->stage);
        $this->assertNull($log->performed_by);
        $this->assertSame(14, $log->new_value['stages']['peer_review']['scheduled_duration']);
        $this->assertSame('2026-10-04', $log->new_value['stages']['peer_review']['start']);
    }

    // ------------------------------------------------------------ STAGE_COMPLETED

    public function test_completing_a_stage_writes_stage_completed_once(): void
    {
        $this->scheduler->initialize($this->manuscript, CarbonImmutable::parse('2026-10-01'));
        $this->scheduler->markStarted($this->manuscript, 'initial_assessment', CarbonImmutable::parse('2026-10-01'));

        $this->scheduler->markCompleted($this->manuscript, 'initial_assessment', CarbonImmutable::parse('2026-10-02'), 2);
        $this->scheduler->markCompleted($this->manuscript, 'initial_assessment', CarbonImmutable::parse('2026-10-09'), 9);

        $log = $this->logs('STAGE_COMPLETED')->firstOrFail();
        $this->assertSame(1, $this->logs('STAGE_COMPLETED')->count());
        $this->assertSame('initial_assessment', $log->stage);
        $this->assertSame('2026-10-02', $log->new_value['actual_end']);
        $this->assertEquals(2, $log->new_value['actual_duration']);
        $this->assertSame(3, $log->new_value['scheduled_duration']);
    }

    public function test_completing_a_stage_without_a_schedule_writes_nothing(): void
    {
        $this->scheduler->markCompleted($this->manuscript, 'peer_review', CarbonImmutable::parse('2026-10-02'));

        $this->assertSame(0, WorkflowAuditLog::count());
    }

    // ------------------------------------------------------------ ML_ESTIMATE_*

    public function test_a_first_estimate_is_created_and_a_recalculation_is_updated(): void
    {
        $prediction = $this->estimate('peer_review', 18);

        $created = $this->logs('ML_ESTIMATE_CREATED')->firstOrFail();
        $this->assertSame('peer_review', $created->stage);
        $this->assertNull($created->previous_value);
        $this->assertEquals(18, $created->new_value['estimated_days']);
        $this->assertSame(0, $this->logs('ML_ESTIMATE_UPDATED')->count());

        $prediction->update(['predicted_days' => 11, 'model_version' => 'rf2_v1_recalc', 'predicted_at' => now()]);

        $updated = $this->logs('ML_ESTIMATE_UPDATED')->firstOrFail();
        $this->assertEquals(18, $updated->previous_value['estimated_days']);
        $this->assertEquals(11, $updated->new_value['estimated_days']);
        $this->assertSame('rf2_v1_recalc', $updated->new_value['model_version']);
        $this->assertSame(1, $this->logs('ML_ESTIMATE_CREATED')->count());
    }

    public function test_an_unchanged_estimate_writes_no_event(): void
    {
        $prediction = $this->estimate('peer_review', 18);

        $prediction->update(['model_version' => 'test_v2']);

        $this->assertSame(1, WorkflowAuditLog::where('manuscript_id', $this->manuscript->id)->count());
    }

    public function test_an_audit_failure_never_blocks_the_estimate_or_the_history(): void
    {
        // The estimate itself must survive even if the audit table is unusable.
        \Illuminate\Support\Facades\Schema::drop('workflow_audit_logs');

        $prediction = $this->estimate('peer_review', 18);

        $this->assertNotNull($prediction->fresh());
        $this->assertSame(1, \App\Models\MlEstimateHistory::where('manuscript_id', $this->manuscript->id)->count());
    }

    // ------------------------------------------------------------ backfill

    public function test_backfill_replay_does_not_write_creation_or_completion_events(): void
    {
        foreach (['initial_assessment' => 3, 'peer_review' => 14, 'revision' => 7, 'production' => 5, 'publication' => 2] as $stage => $days) {
            $this->estimate($stage, $days, $stage . '_early_v1');
        }
        $this->manuscript->forceFill([
            'current_round'                   => 1,
            'created_at'                      => '2026-09-01 09:00:00',
            'initial_assessment_completed_at' => '2026-09-03 10:00:00',
            'peer_review_started_at'          => '2026-09-05 10:00:00',
        ])->saveQuietly();
        WorkflowAuditLog::query()->delete();

        $this->artisan('timeline:backfill')
            ->expectsConfirmation('This creates stage_schedules rows for in-flight manuscripts. Run it for real?', 'yes')
            ->assertSuccessful();

        $this->assertGreaterThan(0, StageSchedule::where('manuscript_id', $this->manuscript->id)->count());
        $this->assertSame(0, $this->logs('SCHEDULE_CREATED')->count());
        $this->assertSame(0, $this->logs('STAGE_COMPLETED')->count());
    }

    public function test_the_audit_switch_is_restored_after_a_quiet_run(): void
    {
        $this->scheduler->withoutAuditEvents(fn () => $this->scheduler->initialize($this->manuscript, CarbonImmutable::parse('2026-10-01')));
        $this->assertSame(0, $this->logs('SCHEDULE_CREATED')->count());

        $this->scheduler->markCompleted($this->manuscript, 'initial_assessment', CarbonImmutable::parse('2026-10-02'), 2);
        $this->assertSame(1, $this->logs('STAGE_COMPLETED')->count());
    }

    // ------------------------------------------------------------ coverage guard

    public function test_every_spec_event_has_an_emitter_in_the_app(): void
    {
        // 18 spec events plus WITHDRAWN (UC28 Withdraw Manuscript).
        $this->assertCount(19, AuditEvent::cases());

        $source = '';
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path()));
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $source .= file_get_contents($file->getPathname());
            }
        }

        foreach (AuditEvent::cases() as $case) {
            $this->assertMatchesRegularExpression(
                '/(AuditEvent|self)::' . $case->name . '\b/',
                $source,
                "{$case->name} is never emitted anywhere in app/."
            );
        }
    }
}
