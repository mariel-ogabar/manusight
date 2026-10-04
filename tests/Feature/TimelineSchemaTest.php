<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlEstimateHistory;
use App\Models\ScheduleAdjustment;
use App\Models\ScheduleAlert;
use App\Models\ScheduleChangeRequest;
use App\Models\StageSchedule;
use App\Models\SubjectArea;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Phase 1 of the dynamic publishing timeline: schema, models and
 * Manuscript relationships only. No scheduling behaviour is tested here
 * (that arrives with TimelineScheduler in Phase 2).
 */
class TimelineSchemaTest extends TestCase
{
    use RefreshDatabase;

    private Manuscript $manuscript;
    private User $eic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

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

    private function makeSchedule(string $stage, int $duration = 14): StageSchedule
    {
        return StageSchedule::create([
            'manuscript_id' => $this->manuscript->id,
            'stage' => $stage,
            'position' => StageSchedule::STAGES[$stage],
            'ml_estimated_duration' => 11.25,
            'scheduled_duration' => $duration,
            'scheduled_start_date' => '2026-10-04',
            'scheduled_end_date' => '2026-10-17',
        ]);
    }

    public function test_all_new_tables_and_manuscript_columns_exist(): void
    {
        foreach ([
            'stage_schedules',
            'schedule_adjustments',
            'ml_estimate_history',
            'schedule_alerts',
            'schedule_change_requests',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table {$table}");
        }

        $this->assertTrue(Schema::hasColumns('manuscripts', [
            'production_started_at',
            'production_completed_at',
            'publication_started_at',
            'publication_completed_at',
        ]));
    }

    public function test_stage_schedule_defaults_and_casts(): void
    {
        $row = $this->makeSchedule('peer_review')->fresh();

        $this->assertFalse($row->is_locked);
        $this->assertFalse($row->is_skipped);
        $this->assertFalse($row->is_manually_adjusted);
        $this->assertFalse($row->ml_update_pending);
        $this->assertNull($row->manual_adjusted_duration);
        $this->assertNull($row->actual_start_date);
        $this->assertFalse($row->isCompleted());

        // Raw ML output keeps its decimals; the scheduled duration is whole days.
        $this->assertSame('11.25', $row->ml_estimated_duration);
        $this->assertSame(14, $row->scheduled_duration);
        $this->assertSame('2026-10-17', $row->scheduled_end_date->toDateString());
    }

    public function test_one_schedule_row_per_manuscript_and_stage(): void
    {
        $this->makeSchedule('peer_review');

        $this->expectException(QueryException::class);
        $this->makeSchedule('peer_review');
    }

    public function test_stage_schedules_relationship_is_returned_in_workflow_order(): void
    {
        // Insert out of order on purpose.
        foreach (['publication', 'initial_assessment', 'revision', 'peer_review', 'production'] as $stage) {
            $this->makeSchedule($stage);
        }

        $this->assertSame(
            ['initial_assessment', 'peer_review', 'revision', 'production', 'publication'],
            $this->manuscript->stageSchedules->pluck('stage')->all()
        );
    }

    public function test_audit_row_is_append_only_and_survives_user_deletion(): void
    {
        $adjustment = ScheduleAdjustment::create([
            'manuscript_id' => $this->manuscript->id,
            'stage' => 'peer_review',
            'user_id' => $this->eic->id,
            'action' => ScheduleAdjustment::ACTION_MANUAL_ADJUST,
            'previous_duration' => 14,
            'new_duration' => 18,
            'previous_end' => '2026-10-17',
            'new_end' => '2026-10-21',
            'reason' => 'Reviewer needs more time',
        ]);

        $this->assertNotNull($adjustment->created_at);
        $this->assertNull($adjustment->updated_at);
        $this->assertFalse(Schema::hasColumn('schedule_adjustments', 'updated_at'));

        $this->eic->forceDelete();

        $this->assertNull($adjustment->fresh()->user_id);
        $this->assertSame(1, $this->manuscript->scheduleAdjustments()->count());
    }

    public function test_related_records_attach_to_the_manuscript(): void
    {
        MlEstimateHistory::create([
            'manuscript_id' => $this->manuscript->id,
            'stage' => 'peer_review',
            'model_version' => 'rf2_v1_recalc',
            'estimated_days' => 11.25,
            'recorded_at' => now(),
        ]);

        ScheduleAlert::create([
            'manuscript_id' => $this->manuscript->id,
            'stage' => 'peer_review',
            'type' => ScheduleAlert::TYPE_OVERDUE,
            'message' => 'Overdue by 2 days',
        ]);
        ScheduleAlert::create([
            'manuscript_id' => $this->manuscript->id,
            'stage' => 'peer_review',
            'type' => ScheduleAlert::TYPE_AT_RISK,
            'message' => 'Less than 20% remaining',
            'resolved_at' => now(),
        ]);

        $request = ScheduleChangeRequest::create([
            'manuscript_id' => $this->manuscript->id,
            'stage' => 'peer_review',
            'requested_by' => $this->eic->id,
            'proposed_duration' => 18,
            'reason' => 'Holiday week',
        ]);

        $this->assertSame(1, $this->manuscript->mlEstimateHistory()->count());
        $this->assertSame('11.25', $this->manuscript->mlEstimateHistory->first()->estimated_days);

        $this->assertSame(2, $this->manuscript->scheduleAlerts()->count());
        $this->assertSame(1, $this->manuscript->scheduleAlerts()->unresolved()->count());

        $this->assertSame(ScheduleChangeRequest::STATUS_PENDING, $request->fresh()->status);
        $this->assertNull($request->fresh()->decided_by);
        $this->assertSame(1, $this->manuscript->scheduleChangeRequests()->pending()->count());
    }

    public function test_new_manuscript_timestamps_are_fillable_and_cast(): void
    {
        $this->manuscript->update([
            'production_started_at' => '2026-10-20 09:00:00',
            'publication_completed_at' => '2026-11-04 17:00:00',
        ]);

        $fresh = $this->manuscript->fresh();

        $this->assertSame('2026-10-20', $fresh->production_started_at->toDateString());
        $this->assertSame('2026-11-04', $fresh->publication_completed_at->toDateString());
        $this->assertNull($fresh->production_completed_at);
        $this->assertNull($fresh->publication_started_at);
    }

    public function test_deleting_a_manuscript_cascades_to_all_timeline_tables(): void
    {
        $this->makeSchedule('peer_review');
        ScheduleAdjustment::create([
            'manuscript_id' => $this->manuscript->id,
            'stage' => 'peer_review',
            'action' => ScheduleAdjustment::ACTION_LOCK,
        ]);

        $this->manuscript->delete();

        $this->assertSame(0, StageSchedule::count());
        $this->assertSame(0, ScheduleAdjustment::count());
    }
}
