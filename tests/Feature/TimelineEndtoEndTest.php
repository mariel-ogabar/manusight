<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlEstimateHistory;
use App\Models\MlPrediction;
use App\Models\ScheduleAdjustment;
use App\Models\ScheduleChangeRequest;
use App\Models\StageSchedule;
use App\Models\SubjectArea;
use App\Models\User;
use App\Services\TimelineScheduler;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Phase 9: the gaps left after Phases 1-8. One test walks the whole feature
 * through real routes (submit, adjust, ML recalc, keep, request, approve,
 * complete); the others cover the hooks Phase 3 could not test at controller
 * level (accept skips revision).
 */
class TimelineEndToEndTest extends TestCase
{
    use RefreshDatabase;

    private Manuscript $manuscript;
    private User $eic;
    private User $editor;
    private User $author;
    private TimelineScheduler $scheduler;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Storage::fake('public');
        $this->seed(RoleSeeder::class);
        $this->scheduler = app(TimelineScheduler::class);

        $this->eic    = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $this->editor = $this->makeUser('Edgar', 'Reyes', 'editor@manusight.test', 'editor');
        $this->author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $journal = Journal::create([
            'title' => 'Journal of Biology', 'abbreviation' => 'JOB-' . uniqid(), 'acronym' => 'JOB',
            'description' => 'Test journal.', 'ref_prefix' => 'JOB', 'ref_year' => (string) now()->year,
            'ref_digits' => 4, 'eic_id' => $this->eic->id, 'is_active' => true,
        ]);

        $this->manuscript = Manuscript::create([
            'user_id' => $this->author->id, 'journal_id' => $journal->id, 'reference_no' => 'JOB-' . uniqid(),
            'title' => 'A Study on Something Biological', 'abstract' => 'Test abstract.',
            'subject_area_id' => SubjectArea::create(['name' => 'Biology'])->id, 'page_count' => 10,
            'stage' => 'peer_review', 'current_round' => 1, 'assigned_editor_id' => $this->editor->id,
        ]);

        foreach (array_keys(StageSchedule::STAGES) as $i => $stage) {
            MlPrediction::create([
                'manuscript_id' => $this->manuscript->id, 'stage' => $stage, 'model_version' => $stage . '_early_v1',
                'predicted_days' => [3, 14, 7, 5, 2][$i], 'predicted_at' => now(),
            ]);
        }

        $this->scheduler->initialize($this->manuscript, CarbonImmutable::parse('2026-10-01'));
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

    private function row(string $stage): StageSchedule
    {
        return StageSchedule::where('manuscript_id', $this->manuscript->id)->where('stage', $stage)->firstOrFail();
    }

    private function range(string $stage): string
    {
        $row = $this->row($stage);

        return $row->scheduled_start_date->toDateString() . ' to ' . $row->scheduled_end_date->toDateString();
    }

    /** Scheduled values as plain strings, so snapshots compare cleanly. */
    private function scheduleSnapshot(): array
    {
        return StageSchedule::where('manuscript_id', $this->manuscript->id)->orderBy('position')->get()
            ->map(fn ($r) => [$r->stage, (int) $r->scheduled_duration, $r->scheduled_start_date->toDateString(), $r->scheduled_end_date->toDateString()])
            ->all();
    }

    public function test_the_whole_feature_works_through_the_real_routes(): void
    {
        // 1. Submission: ML estimate and scheduled duration start equal.
        foreach (StageSchedule::where('manuscript_id', $this->manuscript->id)->get() as $row) {
            $this->assertEquals($row->ml_estimated_duration, $row->scheduled_duration, $row->stage);
        }

        // 2. The EIC stretches peer review from 14 to 18 days; later stages cascade.
        $this->actingAs($this->eic)
            ->postJson(route('eic.manuscripts.timeline.adjust', [$this->manuscript, 'peer_review']), [
                'duration' => 18, 'reason' => 'Reviewers are slow',
            ])
            ->assertOk();

        $this->assertSame('2026-10-04 to 2026-10-21', $this->range('peer_review'));
        $this->assertSame('2026-10-22 to 2026-10-28', $this->range('revision'));
        $this->assertSame('2026-10-29 to 2026-11-02', $this->range('production'));
        $this->assertSame('2026-11-03 to 2026-11-04', $this->range('publication'));
        $this->assertEquals(14, $this->row('peer_review')->ml_estimated_duration, 'ML value is preserved');
        $this->assertSame(1, ScheduleAdjustment::where('action', 'manual_adjust')->count());

        // 3. The ML service recalculates to 11 days: flagged, schedule untouched.
        $before = $this->scheduleSnapshot();

        MlPrediction::where('manuscript_id', $this->manuscript->id)->where('stage', 'peer_review')->first()->update([
            'predicted_days' => 11, 'model_version' => 'rf2_v1_recalc', 'predicted_at' => now(),
        ]);

        $this->assertTrue((bool) $this->row('peer_review')->ml_update_pending);
        $this->assertEquals(11, $this->row('peer_review')->ml_estimated_duration);
        $this->assertSame($before, $this->scheduleSnapshot());
        $this->assertGreaterThanOrEqual(2, MlEstimateHistory::where('manuscript_id', $this->manuscript->id)->where('stage', 'peer_review')->count());

        // 4. The EIC keeps the current schedule: scheduled stays 18, ML stays 11.
        $this->actingAs($this->eic)
            ->postJson(route('eic.manuscripts.timeline.keep', [$this->manuscript, 'peer_review']))
            ->assertOk();

        $this->assertEquals(18, $this->row('peer_review')->scheduled_duration);
        $this->assertEquals(11, $this->row('peer_review')->ml_estimated_duration);
        $this->assertFalse((bool) $this->row('peer_review')->ml_update_pending);

        // 5. The assigned editor requests 20 days; nothing changes until approval.
        $this->actingAs($this->editor)
            ->postJson(route('schedule-requests.store', $this->manuscript), [
                'stage' => 'peer_review', 'proposed_duration' => 20, 'reason' => 'Second reviewer withdrew',
            ])
            ->assertCreated();

        $request = ScheduleChangeRequest::firstOrFail();
        $this->assertSame('pending', $request->status);
        $this->assertEquals(18, $this->row('peer_review')->scheduled_duration);

        // 6. The EIC approves: cascade runs and an audit row carries the requester's reason.
        $this->actingAs($this->eic)
            ->postJson(route('eic.manuscripts.timeline.requests.approve', [$this->manuscript, $request]))
            ->assertOk();

        $this->assertSame('approved', $request->fresh()->status);
        $this->assertEquals(20, $this->row('peer_review')->scheduled_duration);
        $this->assertSame('2026-10-04 to 2026-10-23', $this->range('peer_review'));
        $this->assertSame('2026-10-24 to 2026-10-30', $this->range('revision'));
        $audit = ScheduleAdjustment::where('action', 'request_approved')->firstOrFail();
        $this->assertSame('Second reviewer withdrew', $audit->reason);

        // 7. Actual dates are stored apart from the ML and scheduled values.
        $this->scheduler->markStarted($this->manuscript, 'peer_review', CarbonImmutable::parse('2026-10-04'));
        $this->scheduler->markCompleted($this->manuscript, 'peer_review', CarbonImmutable::parse('2026-10-20'), 16.0);

        $row = $this->row('peer_review');
        $this->assertSame('2026-10-20', $row->actual_end_date->toDateString());
        $this->assertEquals(16, $row->actual_duration);
        $this->assertEquals(20, $row->scheduled_duration);
        $this->assertEquals(11, $row->ml_estimated_duration);
        $this->assertNull(MlPrediction::where('manuscript_id', $this->manuscript->id)->where('stage', 'peer_review')->first()->actual_days);

        // 8. Authors and editors cannot touch the schedule directly.
        $this->actingAs($this->author)
            ->postJson(route('eic.manuscripts.timeline.adjust', [$this->manuscript, 'production']), ['duration' => 9])
            ->assertForbidden();
        $this->actingAs($this->editor)
            ->postJson(route('eic.manuscripts.timeline.adjust', [$this->manuscript, 'production']), ['duration' => 9])
            ->assertForbidden();
    }

    public function test_an_accept_decision_skips_revision_and_pulls_later_stages_forward(): void
    {
        $this->assertSame('2026-10-18 to 2026-10-24', $this->range('revision'));

        $this->actingAs($this->eic)
            ->post(route('eic.manuscripts.final-decision', $this->manuscript), [
                'decision' => 'accept',
                'remarks' => 'Accepted.',
                'selected_file_ids' => [999999],
            ])
            ->assertRedirect();

        $this->assertSame('twg_endorsement', $this->manuscript->fresh()->stage);
        $this->assertTrue((bool) $this->row('revision')->is_skipped);

        // Production now starts the day after peer review ends (Oct 17).
        $this->assertSame('2026-10-18 to 2026-10-22', $this->range('production'));
        $this->assertSame('2026-10-23 to 2026-10-24', $this->range('publication'));
    }

    public function test_a_revision_decision_after_an_accept_style_skip_brings_revision_back(): void
    {
        $this->scheduler->skipStage($this->manuscript, 'revision', true, $this->eic);
        $this->assertTrue((bool) $this->row('revision')->is_skipped);

        $this->actingAs($this->eic)
            ->post(route('eic.manuscripts.final-decision', $this->manuscript), [
                'decision' => 'minor_revision',
                'remarks' => 'Please revise.',
            ])
            ->assertRedirect();

        $this->assertFalse((bool) $this->row('revision')->is_skipped);
        $this->assertSame('2026-10-18 to 2026-10-24', $this->range('revision'));
        $this->assertSame('2026-10-25 to 2026-10-29', $this->range('production'));
    }
}
