<?php

namespace Tests\Feature;

use App\Models\EditorialFeedback;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\ScheduleAdjustment;
use App\Models\StageSchedule;
use App\Models\SubjectArea;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Phase 8: timeline:backfill. Reads existing timestamps, never invents dates,
 * never touches the new start columns or ml_predictions, and a dry run saves nothing.
 */
class TimelineBackfillTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;
    private User $author;
    private User $eic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->eic    = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $this->author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $this->journal = Journal::create([
            'title' => 'Journal of Biology', 'abbreviation' => 'JOB-' . uniqid(), 'acronym' => 'JOB',
            'description' => 'Test journal.', 'ref_prefix' => 'JOB', 'ref_year' => (string) now()->year,
            'ref_digits' => 4, 'eic_id' => $this->eic->id, 'is_active' => true,
        ]);
    }

    private function makeUser(string $first, string $last, string $email, string $role): User
    {
        $user = User::create([
            'first_name' => $first, 'last_name' => $last, 'email' => $email,
            'password' => Hash::make('Demo1234!'), 'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function manuscript(string $stage, array $overrides = [], bool $withMl = true): Manuscript
    {
        $m = Manuscript::create(array_merge([
            'user_id' => $this->author->id, 'journal_id' => $this->journal->id, 'reference_no' => 'JOB-' . uniqid(),
            'title' => 'Old Manuscript', 'abstract' => 'Test abstract.',
            'subject_area_id' => SubjectArea::firstOrCreate(['name' => 'Biology'])->id, 'page_count' => 10,
            'stage' => $stage, 'current_round' => 1,
        ], $overrides));

        $m->forceFill(['created_at' => '2026-09-01 09:00:00'])->saveQuietly();

        if ($withMl) {
            foreach (['initial_assessment' => 3, 'peer_review' => 14, 'revision' => 7, 'production' => 5, 'publication' => 2] as $s => $d) {
                MlPrediction::create([
                    'manuscript_id' => $m->id, 'stage' => $s, 'model_version' => $s . '_early_v1',
                    'predicted_days' => $d, 'predicted_at' => now(),
                ]);
            }
        }

        return $m->fresh();
    }

    private function row(Manuscript $m, string $stage): StageSchedule
    {
        return StageSchedule::where('manuscript_id', $m->id)->where('stage', $stage)->firstOrFail();
    }

    private function backfill(array $options = []): int
    {
        return $this->artisan('timeline:backfill', $options)->run();
    }

    public function test_a_manuscript_in_peer_review_gets_a_schedule_with_finished_stages_recorded(): void
    {
        $m = $this->manuscript('peer_review', [
            'initial_assessment_completed_at' => '2026-09-03 10:00:00',
            'actual_initial_assessment_days'  => 2.1,
            'peer_review_started_at'          => '2026-09-05 10:00:00',
        ]);

        $this->artisan('timeline:backfill')->expectsConfirmation('This creates stage_schedules rows for in-flight manuscripts. Run it for real?', 'yes')->assertSuccessful();

        $this->assertSame(5, StageSchedule::where('manuscript_id', $m->id)->count());

        $ia = $this->row($m, 'initial_assessment');
        $this->assertSame('2026-09-03', $ia->actual_end_date->toDateString());
        $this->assertEquals(2.1, (float) $ia->actual_duration);
        $this->assertEquals(3, $ia->ml_estimated_duration);
        $this->assertEquals(3, $ia->scheduled_duration);

        $pr = $this->row($m, 'peer_review');
        $this->assertSame('2026-09-05', $pr->actual_start_date->toDateString());
        $this->assertNull($pr->actual_end_date);
        $this->assertEquals(14, $pr->ml_estimated_duration);
        $this->assertEquals(14, $pr->scheduled_duration);

        // Peer review is scheduled from the day after the real initial assessment end.
        $this->assertSame('2026-09-04', $pr->scheduled_start_date->toDateString());
    }

    public function test_backfill_leaves_no_audit_rows_behind(): void
    {
        $this->manuscript('peer_review', [
            'initial_assessment_completed_at' => '2026-09-03 10:00:00',
            'peer_review_started_at'          => '2026-09-05 10:00:00',
        ]);

        $this->artisan('timeline:backfill')->expectsConfirmation('This creates stage_schedules rows for in-flight manuscripts. Run it for real?', 'yes')->assertSuccessful();

        $this->assertSame(0, ScheduleAdjustment::count());
    }

    public function test_a_dry_run_saves_nothing_but_reports_what_it_would_do(): void
    {
        $this->manuscript('peer_review', [
            'initial_assessment_completed_at' => '2026-09-03 10:00:00',
            'peer_review_started_at'          => '2026-09-05 10:00:00',
        ]);

        $this->artisan('timeline:backfill', ['--dry-run' => true])
            ->expectsOutputToContain('DRY RUN, nothing saved] Schedules that would be created: 1')
            ->assertSuccessful();

        $this->assertSame(0, StageSchedule::count());
        $this->assertSame(0, ScheduleAdjustment::count());
    }

    public function test_running_it_twice_changes_nothing_the_second_time(): void
    {
        $m = $this->manuscript('peer_review', [
            'initial_assessment_completed_at' => '2026-09-03 10:00:00',
            'peer_review_started_at'          => '2026-09-05 10:00:00',
        ]);

        $this->artisan('timeline:backfill')->expectsConfirmation('This creates stage_schedules rows for in-flight manuscripts. Run it for real?', 'yes')->assertSuccessful();
        $first = StageSchedule::where('manuscript_id', $m->id)->orderBy('position')->get()->toArray();

        $this->artisan('timeline:backfill')
            ->expectsConfirmation('This creates stage_schedules rows for in-flight manuscripts. Run it for real?', 'yes')
            ->expectsOutputToContain('Schedules created: 0')
            ->assertSuccessful();

        $this->assertSame($first, StageSchedule::where('manuscript_id', $m->id)->orderBy('position')->get()->toArray());
    }

    public function test_a_manuscript_that_already_has_a_schedule_is_untouched(): void
    {
        $m = $this->manuscript('peer_review', ['initial_assessment_completed_at' => '2026-09-03 10:00:00', 'peer_review_started_at' => '2026-09-05 10:00:00']);
        app(\App\Services\TimelineScheduler::class)->initialize($m, CarbonImmutable::parse('2026-09-01'));
        $this->row($m, 'peer_review')->update(['manual_adjusted_duration' => 20, 'scheduled_duration' => 20, 'is_manually_adjusted' => true]);

        $this->artisan('timeline:backfill')->expectsConfirmation('This creates stage_schedules rows for in-flight manuscripts. Run it for real?', 'yes')->assertSuccessful();

        $this->assertEquals(20, $this->row($m, 'peer_review')->scheduled_duration);
        $this->assertNull($this->row($m, 'initial_assessment')->actual_end_date);
    }

    public function test_rejected_and_published_manuscripts_are_left_alone(): void
    {
        $rejected = $this->manuscript('final_editorial_decision');
        EditorialFeedback::create([
            'manuscript_id' => $rejected->id, 'user_id' => $this->eic->id, 'role_type' => 'eic',
            'stage' => 'final_editorial_decision', 'recommendation' => 'reject', 'remarks' => 'No.',
            'round' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $published = $this->manuscript('publication', ['published_at' => now()]);

        $this->artisan('timeline:backfill', ['--dry-run' => true])
            ->expectsOutputToContain('1 published, 1 rejected')
            ->assertSuccessful();

        $this->artisan('timeline:backfill')->expectsConfirmation('This creates stage_schedules rows for in-flight manuscripts. Run it for real?', 'yes')->assertSuccessful();

        $this->assertSame(0, StageSchedule::where('manuscript_id', $rejected->id)->count());
        $this->assertSame(0, StageSchedule::where('manuscript_id', $published->id)->count());
    }

    public function test_a_manuscript_in_production_skips_revision_and_is_not_given_invented_start_dates(): void
    {
        $m = $this->manuscript('production', [
            'initial_assessment_completed_at' => '2026-09-03 10:00:00',
            'peer_review_started_at'          => '2026-09-05 10:00:00',
            'peer_review_completed_at'        => '2026-09-18 10:00:00',
            'actual_peer_review_days'         => 13.0,
        ]);

        $this->artisan('timeline:backfill')->expectsConfirmation('This creates stage_schedules rows for in-flight manuscripts. Run it for real?', 'yes')->assertSuccessful();

        $this->assertTrue((bool) $this->row($m, 'revision')->is_skipped);
        $this->assertSame('2026-09-18', $this->row($m, 'peer_review')->actual_end_date->toDateString());

        // No production start was recorded, and the backfill does not make one up.
        $this->assertNull($this->row($m, 'production')->actual_start_date);
        $fresh = $m->fresh();
        $this->assertNull($fresh->production_started_at);
        $this->assertNull($fresh->publication_started_at);

        // Production follows the real end of peer review, revision being skipped.
        $this->assertSame('2026-09-19', $this->row($m, 'production')->scheduled_start_date->toDateString());
    }

    public function test_a_manuscript_with_a_missing_timestamp_is_skipped_and_reported(): void
    {
        $m = $this->manuscript('production', [
            'initial_assessment_completed_at' => '2026-09-03 10:00:00',
            'peer_review_started_at'          => '2026-09-05 10:00:00',
            // peer_review_completed_at missing even though it is in production
        ]);

        $this->artisan('timeline:backfill')
            ->expectsConfirmation('This creates stage_schedules rows for in-flight manuscripts. Run it for real?', 'yes')
            ->expectsOutputToContain('need a manual look')
            ->assertSuccessful();

        $this->assertSame(0, StageSchedule::where('manuscript_id', $m->id)->count());
    }

    public function test_declining_the_confirmation_changes_nothing(): void
    {
        $this->manuscript('peer_review', ['initial_assessment_completed_at' => '2026-09-03 10:00:00', 'peer_review_started_at' => '2026-09-05 10:00:00']);

        $this->artisan('timeline:backfill')
            ->expectsConfirmation('This creates stage_schedules rows for in-flight manuscripts. Run it for real?', 'no')
            ->expectsOutputToContain('Nothing was changed')
            ->assertSuccessful();

        $this->assertSame(0, StageSchedule::count());
    }

    public function test_the_backfill_never_writes_to_ml_predictions(): void
    {
        $m = $this->manuscript('peer_review', ['initial_assessment_completed_at' => '2026-09-03 10:00:00', 'peer_review_started_at' => '2026-09-05 10:00:00']);
        $before = MlPrediction::where('manuscript_id', $m->id)->orderBy('id')->get()->toArray();

        $this->artisan('timeline:backfill')->expectsConfirmation('This creates stage_schedules rows for in-flight manuscripts. Run it for real?', 'yes')->assertSuccessful();

        $this->assertSame($before, MlPrediction::where('manuscript_id', $m->id)->orderBy('id')->get()->toArray());
    }

    public function test_a_manuscript_with_no_ml_rows_falls_back_to_the_default_durations(): void
    {
        $m = $this->manuscript('initial_assessment', [], false);

        $this->artisan('timeline:backfill')->expectsConfirmation('This creates stage_schedules rows for in-flight manuscripts. Run it for real?', 'yes')->assertSuccessful();

        $this->assertSame(5, StageSchedule::where('manuscript_id', $m->id)->count());
        $this->assertNull($this->row($m, 'peer_review')->ml_estimated_duration);
        $this->assertEquals(14, $this->row($m, 'peer_review')->scheduled_duration);
    }
}
