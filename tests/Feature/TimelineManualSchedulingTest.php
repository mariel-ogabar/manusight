<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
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
 * Manual scheduling: the EIC picks each stage's dates on a calendar; nothing
 * is laid out or shifted automatically.
 */
class TimelineManualSchedulingTest extends TestCase
{
    use RefreshDatabase;

    private Manuscript $manuscript;
    private User $eic;
    private User $otherEic;
    private TimelineScheduler $scheduler;

    protected function setUp(): void
    {
        parent::setUp();

        config(['timeline.scheduling_mode' => 'manual']);
        $this->seed(RoleSeeder::class);
        $this->scheduler = app(TimelineScheduler::class);

        $this->eic      = $this->makeUser('eic@manusight.test', 'eic');
        $this->otherEic = $this->makeUser('othereic@manusight.test', 'eic');
        $author         = $this->makeUser('author@manusight.test', 'author');

        $journal = Journal::create([
            'title' => 'Journal of Biology', 'abbreviation' => 'JOB-' . uniqid(), 'acronym' => 'JOB',
            'description' => 'Test journal.', 'ref_prefix' => 'JOB', 'ref_year' => (string) now()->year,
            'ref_digits' => 4, 'eic_id' => $this->eic->id, 'is_active' => true,
        ]);

        $this->manuscript = Manuscript::create([
            'user_id' => $author->id, 'journal_id' => $journal->id, 'reference_no' => 'JOB-' . uniqid(),
            'title' => 'A Study', 'abstract' => 'Test abstract.',
            'subject_area_id' => SubjectArea::create(['name' => 'Biology'])->id,
            'page_count' => 10, 'stage' => 'initial_assessment',
        ]);

        foreach (array_keys(StageSchedule::STAGES) as $i => $stage) {
            MlPrediction::create([
                'manuscript_id' => $this->manuscript->id, 'stage' => $stage, 'model_version' => 'test_v1',
                'predicted_days' => [3, 14, 7, 5, 2][$i], 'predicted_at' => now(),
            ]);
        }

        $this->scheduler->initialize($this->manuscript);
    }

    private function makeUser(string $email, string $role): User
    {
        $user = User::create([
            'first_name' => 'Test', 'last_name' => ucfirst($role), 'email' => $email,
            'password' => Hash::make('Demo1234!'), 'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function row(string $stage): StageSchedule
    {
        return StageSchedule::where('manuscript_id', $this->manuscript->id)->where('stage', $stage)->firstOrFail();
    }

    private function set(string $stage, string $start, string $end)
    {
        return $this->scheduler->setDates($this->manuscript, $stage, CarbonImmutable::parse($start), CarbonImmutable::parse($end), $this->eic);
    }

    public function test_initialize_invents_no_dates_in_manual_mode(): void
    {
        $rows = StageSchedule::where('manuscript_id', $this->manuscript->id)->get();

        $this->assertCount(5, $rows);
        foreach ($rows as $row) {
            $this->assertNull($row->scheduled_start_date);
            $this->assertNull($row->scheduled_end_date);
            $this->assertNotNull($row->scheduled_duration, 'the ML suggestion is still stored');
        }
    }

    public function test_set_dates_saves_range_derives_duration_and_moves_nothing_else(): void
    {
        $this->set('initial_assessment', '2026-10-05', '2026-10-08');

        $row = $this->row('initial_assessment');
        $this->assertSame('2026-10-05', $row->scheduled_start_date->toDateString());
        $this->assertSame('2026-10-08', $row->scheduled_end_date->toDateString());
        $this->assertSame(4, $row->scheduled_duration);
        $this->assertSame('2026-10-08', $row->original_scheduled_end_date->toDateString());
        $this->assertNull($this->row('peer_review')->scheduled_start_date);

        // Editing again keeps the ORIGINAL deadline and still moves no other stage.
        $this->set('initial_assessment', '2026-10-05', '2026-10-10');
        $this->assertSame('2026-10-08', $this->row('initial_assessment')->original_scheduled_end_date->toDateString());
        $this->assertNull($this->row('peer_review')->scheduled_start_date);
    }

    public function test_dates_must_stay_in_workflow_order(): void
    {
        $this->set('initial_assessment', '2026-10-05', '2026-10-08');
        $this->set('peer_review', '2026-10-09', '2026-10-20');

        try {
            $this->set('peer_review', '2026-10-08', '2026-10-20');
            $this->fail('Starting before the previous stage ends should be rejected.');
        } catch (ScheduleException $e) {
            $this->assertStringContainsString('cannot start before', $e->getMessage());
        }

        try {
            $this->set('initial_assessment', '2026-10-05', '2026-10-09');
            $this->fail('Ending on the day the next stage starts should be rejected.');
        } catch (ScheduleException $e) {
            $this->assertStringContainsString('cannot end on or after', $e->getMessage());
        }
    }

    public function test_completing_a_stage_does_not_shift_manually_set_dates(): void
    {
        $this->set('initial_assessment', '2026-10-05', '2026-10-08');
        $this->set('peer_review', '2026-10-12', '2026-10-25');

        $this->scheduler->markStarted($this->manuscript, 'initial_assessment', CarbonImmutable::parse('2026-10-05'));
        $this->scheduler->markCompleted($this->manuscript, 'initial_assessment', CarbonImmutable::parse('2026-10-10'));

        $this->assertSame('2026-10-12', $this->row('peer_review')->scheduled_start_date->toDateString());
        $this->assertSame('2026-10-25', $this->row('peer_review')->scheduled_end_date->toDateString());
    }

    public function test_eic_can_set_up_a_schedule_for_a_manuscript_that_has_none(): void
    {
        StageSchedule::where('manuscript_id', $this->manuscript->id)->delete();
        $url = route('eic.manuscripts.timeline.initialize', $this->manuscript);

        $this->actingAs($this->otherEic)->postJson($url)->assertForbidden();
        $this->assertSame(0, StageSchedule::where('manuscript_id', $this->manuscript->id)->count());

        $this->actingAs($this->eic)->postJson($url)->assertOk();
        $this->assertSame(5, StageSchedule::where('manuscript_id', $this->manuscript->id)->count());
        $this->assertNull($this->row('peer_review')->scheduled_start_date);

        // Idempotent: a second call keeps the same rows.
        $this->actingAs($this->eic)->postJson($url)->assertOk();
        $this->assertSame(5, StageSchedule::where('manuscript_id', $this->manuscript->id)->count());
    }

    public function test_dates_endpoint_authorization_and_validation(): void
    {
        $url = route('eic.manuscripts.timeline.dates', [$this->manuscript, 'initial_assessment']);

        $this->actingAs($this->otherEic)->postJson($url, ['start_date' => '2026-10-05', 'end_date' => '2026-10-08'])->assertForbidden();

        $this->actingAs($this->eic)->postJson($url, ['start_date' => '2026-10-08', 'end_date' => '2026-10-05'])->assertStatus(422);

        $this->actingAs($this->eic)->postJson($url, ['start_date' => '2026-10-05', 'end_date' => '2026-10-08'])
            ->assertOk()
            ->assertJsonPath('changes.0.new_end', '2026-10-08');
    }
}
