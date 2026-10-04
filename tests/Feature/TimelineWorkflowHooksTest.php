<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlEstimateHistory;
use App\Models\MlPrediction;
use App\Models\ScheduleAdjustment;
use App\Models\StageSchedule;
use App\Models\SubjectArea;
use App\Models\User;
use App\Notifications\ManuscriptNotification;
use App\Services\TimelineScheduler;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Phase 3: workflow hooks. The MlPredictionObserver, reopenStage(), and the
 * small additions next to each existing actual-duration write.
 */
class TimelineWorkflowHooksTest extends TestCase
{
    use RefreshDatabase;

    private Manuscript $manuscript;
    private User $eic;
    private User $author;
    private TimelineScheduler $scheduler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->scheduler = app(TimelineScheduler::class);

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

    /** ml_predictions rows with early estimates, then the schedule laid out from them. */
    private function submitWithEstimates(array $days = [
        'initial_assessment' => 3, 'peer_review' => 18, 'revision' => 7, 'production' => 5, 'publication' => 2,
    ]): void
    {
        foreach ($days as $stage => $value) {
            MlPrediction::create([
                'manuscript_id' => $this->manuscript->id,
                'stage' => $stage,
                'model_version' => $stage . '_early_v1',
                'predicted_days' => $value,
                'predicted_at' => now(),
            ]);
        }

        $this->scheduler->initialize($this->manuscript);
    }

    private function row(string $stage): StageSchedule
    {
        return StageSchedule::where('manuscript_id', $this->manuscript->id)->where('stage', $stage)->firstOrFail();
    }

    private function prediction(string $stage): MlPrediction
    {
        return MlPrediction::where('manuscript_id', $this->manuscript->id)->where('stage', $stage)->firstOrFail();
    }

    // ------------------------------------------------------------------
    // Observer
    // ------------------------------------------------------------------

    public function test_every_new_predicted_days_value_is_recorded_in_history(): void
    {
        $this->submitWithEstimates();

        $this->assertSame(1, MlEstimateHistory::where('manuscript_id', $this->manuscript->id)->where('stage', 'peer_review')->count());

        $this->prediction('peer_review')->update([
            'predicted_days' => 11,
            'model_version' => 'rf2_v1_recalc',
            'predicted_at' => now(),
        ]);

        $history = MlEstimateHistory::where('manuscript_id', $this->manuscript->id)
            ->where('stage', 'peer_review')
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $history);
        $this->assertEquals(18, $history[0]->estimated_days);
        $this->assertEquals(11, $history[1]->estimated_days);
        $this->assertSame('rf2_v1_recalc', $history[1]->model_version);
    }

    public function test_recalc_flags_the_row_but_never_changes_the_schedule(): void
    {
        Notification::fake();
        $this->submitWithEstimates();
        $before = $this->row('peer_review');

        $this->prediction('peer_review')->update([
            'predicted_days' => 11,
            'model_version' => 'rf2_v1_recalc',
            'predicted_at' => now(),
        ]);

        $after = $this->row('peer_review');

        $this->assertEquals(11, $after->ml_estimated_duration);
        $this->assertEquals(18, $after->previous_ml_estimated_duration);
        $this->assertTrue($after->ml_update_pending);

        // The schedule itself is untouched.
        $this->assertSame(18, $after->scheduled_duration);
        $this->assertEquals($before->scheduled_start_date, $after->scheduled_start_date);
        $this->assertEquals($before->scheduled_end_date, $after->scheduled_end_date);
        $this->assertSame(0, ScheduleAdjustment::where('manuscript_id', $this->manuscript->id)->count());

        Notification::assertSentTo($this->eic, ManuscriptNotification::class);
    }

    public function test_recalc_is_detected_from_input_features_when_the_version_name_has_no_recalc(): void
    {
        Notification::fake();
        $this->submitWithEstimates();

        // The ML service returns whatever version string is loaded.
        $this->prediction('peer_review')->update([
            'predicted_days' => 11,
            'model_version' => 'rf2_20261001',
            'predicted_at' => now(),
            'input_features' => ['current_prediction_inputs' => ['reviewer_count' => 3]],
        ]);

        $this->assertTrue($this->row('peer_review')->ml_update_pending);
        $this->assertEquals(11, $this->row('peer_review')->ml_estimated_duration);
    }

    public function test_an_early_prediction_is_history_only(): void
    {
        Notification::fake();
        $this->submitWithEstimates();

        $this->prediction('peer_review')->update([
            'predicted_days' => 9,
            'model_version' => 'rf2_v1_early',
            'predicted_at' => now(),
        ]);

        $row = $this->row('peer_review');

        $this->assertEquals(18, $row->ml_estimated_duration);
        $this->assertNull($row->previous_ml_estimated_duration);
        $this->assertFalse($row->ml_update_pending);
        $this->assertSame(2, MlEstimateHistory::where('manuscript_id', $this->manuscript->id)->where('stage', 'peer_review')->count());
        Notification::assertNothingSent();
    }

    public function test_a_recalc_that_rounds_to_the_scheduled_duration_is_not_pending(): void
    {
        Notification::fake();
        $this->submitWithEstimates();

        $this->prediction('peer_review')->update([
            'predicted_days' => 18.2,
            'model_version' => 'rf2_v1_recalc',
            'predicted_at' => now(),
        ]);

        $row = $this->row('peer_review');

        $this->assertFalse($row->ml_update_pending);
        $this->assertEquals(18.2, $row->ml_estimated_duration);
        Notification::assertNothingSent();
    }

    public function test_a_recalc_for_a_completed_stage_leaves_the_schedule_row_alone(): void
    {
        Notification::fake();
        $this->submitWithEstimates();
        $this->scheduler->markStarted($this->manuscript, 'peer_review');
        $this->scheduler->markCompleted($this->manuscript, 'peer_review', now(), 12.0);

        $this->prediction('peer_review')->update([
            'predicted_days' => 11,
            'model_version' => 'rf2_v1_recalc',
            'predicted_at' => now(),
        ]);

        $row = $this->row('peer_review');

        $this->assertEquals(18, $row->ml_estimated_duration);
        $this->assertFalse($row->ml_update_pending);
        Notification::assertNothingSent();
    }

    public function test_a_prediction_without_a_schedule_row_does_not_error(): void
    {
        MlPrediction::create([
            'manuscript_id' => $this->manuscript->id,
            'stage' => 'peer_review',
            'model_version' => 'rf2_v1_early',
            'predicted_days' => 14,
            'predicted_at' => now(),
        ])->update([
            'predicted_days' => 10,
            'model_version' => 'rf2_v1_recalc',
        ]);

        $this->assertSame(0, StageSchedule::where('manuscript_id', $this->manuscript->id)->count());
        $this->assertSame(2, MlEstimateHistory::where('manuscript_id', $this->manuscript->id)->count());
    }

    public function test_apply_and_keep_after_a_recalc_match_the_spec(): void
    {
        Notification::fake();
        $this->submitWithEstimates();

        $this->prediction('peer_review')->update([
            'predicted_days' => 11,
            'model_version' => 'rf2_v1_recalc',
            'predicted_at' => now(),
        ]);

        // Keep: ML = 11, scheduled stays 18.
        $this->scheduler->keepSchedule($this->manuscript, 'peer_review', $this->eic);
        $kept = $this->row('peer_review');
        $this->assertEquals(11, $kept->ml_estimated_duration);
        $this->assertSame(18, $kept->scheduled_duration);
        $this->assertFalse($kept->ml_update_pending);

        // A later recalc, then Apply: ML = 12 and scheduled = 12.
        $this->prediction('peer_review')->update([
            'predicted_days' => 12,
            'model_version' => 'rf2_v1_recalc',
            'predicted_at' => now(),
        ]);
        $this->scheduler->applyMlUpdate($this->manuscript, 'peer_review', $this->eic);
        $applied = $this->row('peer_review');
        $this->assertEquals(12, $applied->ml_estimated_duration);
        $this->assertSame(12, $applied->scheduled_duration);

        // History kept all three values; ml_predictions was never written by the scheduler.
        $this->assertSame(3, MlEstimateHistory::where('manuscript_id', $this->manuscript->id)->where('stage', 'peer_review')->count());
        $this->assertEquals(12, $this->prediction('peer_review')->predicted_days);
    }

    // ------------------------------------------------------------------
    // reopenStage (second revision round)
    // ------------------------------------------------------------------

    public function test_second_revision_round_keeps_first_start_and_records_last_end(): void
    {
        $this->submitWithEstimates();

        $this->scheduler->markStarted($this->manuscript, 'revision', now()->subDays(20));
        $this->scheduler->markCompleted($this->manuscript, 'revision', now()->subDays(10), 8.0);
        $this->assertTrue($this->row('revision')->isCompleted());

        // Round two: re-opened, start kept, end cleared.
        $this->scheduler->reopenStage($this->manuscript, 'revision', $this->eic);
        $this->scheduler->markStarted($this->manuscript, 'revision'); // must not overwrite

        $reopened = $this->row('revision');
        $this->assertFalse($reopened->isCompleted());
        $this->assertNull($reopened->actual_duration);
        $this->assertSame(now()->subDays(20)->toDateString(), $reopened->actual_start_date->toDateString());

        $this->scheduler->markCompleted($this->manuscript, 'revision', now(), 5.0);

        $done = $this->row('revision');
        $this->assertSame(now()->subDays(20)->toDateString(), $done->actual_start_date->toDateString());
        $this->assertSame(now()->toDateString(), $done->actual_end_date->toDateString());
        $this->assertEquals(5.0, $done->actual_duration);
    }

    public function test_reopening_a_stage_that_is_not_completed_is_a_no_op(): void
    {
        $this->submitWithEstimates();

        $result = $this->scheduler->reopenStage($this->manuscript, 'revision', $this->eic);

        $this->assertFalse($result->applied);
        $this->assertFalse($this->row('revision')->isCompleted());
    }

    // ------------------------------------------------------------------
    // Controller hooks
    // ------------------------------------------------------------------

    public function test_assess_initial_records_the_actual_dates_on_the_schedule(): void
    {
        Notification::fake();
        $this->submitWithEstimates();
        $this->manuscript->update(['stage' => 'initial_assessment']);

        $this->actingAs($this->eic)
            ->post(route('eic.manuscripts.assess', $this->manuscript), ['decision' => 'approve'])
            ->assertSessionHas('success');

        $row = $this->row('initial_assessment');

        $this->assertTrue($row->isCompleted());
        $this->assertSame(now()->toDateString(), $row->actual_end_date->toDateString());
        $this->assertNotNull($row->actual_duration);

        // Scheduled values and the ML estimate were not touched by the hook.
        $this->assertSame(3, $row->scheduled_duration);
        $this->assertEquals(3, $row->ml_estimated_duration);
    }

    public function test_assign_editor_marks_peer_review_started(): void
    {
        Notification::fake();
        $this->submitWithEstimates();
        $this->manuscript->update(['stage' => 'editor_assignment']);

        $editor = $this->makeUser('Edgar', 'Reyes', 'editor@manusight.test', 'editor');
        \App\Models\JournalStaff::create([
            'journal_id' => $this->manuscript->journal_id,
            'user_id' => $editor->id,
            'role' => 'editor',
        ]);

        $this->actingAs($this->eic)
            ->post(route('eic.manuscripts.assign-editor', $this->manuscript), ['editor_id' => $editor->id])
            ->assertRedirect();

        $this->assertSame(now()->toDateString(), $this->row('peer_review')->actual_start_date->toDateString());
    }

    public function test_minor_revision_decision_completes_peer_review_and_starts_revision(): void
    {
        Notification::fake();
        Http::fake(['*' => Http::response([], 500)]);
        $this->submitWithEstimates();
        $this->manuscript->update(['peer_review_started_at' => now()->subDays(9)]);
        $this->scheduler->skipStage($this->manuscript, 'revision', true);

        $this->actingAs($this->eic)
            ->post(route('eic.manuscripts.final-decision', $this->manuscript), [
                'decision' => 'minor_revision',
                'remarks' => 'Please fix the figures.',
            ])
            ->assertRedirect();

        $peerReview = $this->row('peer_review');
        $revision   = $this->row('revision');

        $this->assertTrue($peerReview->isCompleted());
        $this->assertEqualsWithDelta(9.0, (float) $peerReview->actual_duration, 0.1);
        $this->assertFalse($revision->is_skipped);
        $this->assertSame(now()->toDateString(), $revision->actual_start_date->toDateString());

        // Scheduled and ML values of the finished stage stay as they were.
        $this->assertSame(18, $peerReview->scheduled_duration);
        $this->assertEquals(18, $peerReview->ml_estimated_duration);
    }

    public function test_endorsement_starts_production(): void
    {
        Notification::fake();
        Http::fake(['*' => Http::response([], 500)]);
        $this->submitWithEstimates();
        $this->manuscript->update(['stage' => 'twg_endorsement']);

        $this->actingAs($this->eic)
            ->post(route('eic.manuscripts.endorse', $this->manuscript), ['decision' => 'endorse'])
            ->assertRedirect();

        $this->manuscript->refresh();

        $this->assertSame('production', $this->manuscript->stage);
        $this->assertNotNull($this->manuscript->production_started_at);
        $this->assertSame(now()->toDateString(), $this->row('production')->actual_start_date->toDateString());
    }

    public function test_final_proof_approval_uses_the_production_start_column_and_starts_publication(): void
    {
        Notification::fake();
        $this->submitWithEstimates();

        // Submitted long ago, but production only began 4 days ago.
        $this->manuscript->update([
            'stage' => 'production',
            'production_stage' => 'final_proof',
            'final_proof_substage' => 'pending_author_review',
            'production_started_at' => now()->subDays(4),
        ]);
        $this->scheduler->markStarted($this->manuscript, 'production', now()->subDays(4));

        $this->actingAs($this->author)
            ->post(route('author.manuscripts.final-proof-review.store', $this->manuscript), ['decision' => 'approve']);

        $this->manuscript->refresh();

        $this->assertNotNull($this->manuscript->production_completed_at);
        $this->assertNotNull($this->manuscript->publication_started_at);
        // The training target (ml_predictions.actual_days) is measured from production_started_at.
        $this->assertEqualsWithDelta(4.0, (float) $this->prediction('production')->actual_days, 0.1);

        $production = $this->row('production');
        $this->assertTrue($production->isCompleted());
        $this->assertEqualsWithDelta(4.0, (float) $production->actual_duration, 0.1);
        $this->assertSame(now()->toDateString(), $this->row('publication')->actual_start_date->toDateString());

        // Scheduled and ML values stay as they were.
        $this->assertSame(5, $production->scheduled_duration);
        $this->assertEquals(5, $production->ml_estimated_duration);
    }

    public function test_final_proof_approval_falls_back_to_created_at_without_a_production_start(): void
    {
        Notification::fake();
        $this->submitWithEstimates();

        \Illuminate\Support\Facades\DB::table('manuscripts')->where('id', $this->manuscript->id)->update([
            'created_at' => now()->subDays(30),
            'stage' => 'production',
            'production_stage' => 'final_proof',
            'final_proof_substage' => 'pending_author_review',
        ]);

        $this->actingAs($this->author)
            ->post(route('author.manuscripts.final-proof-review.store', $this->manuscript->fresh()), ['decision' => 'approve']);

        $this->assertEqualsWithDelta(30.0, (float) $this->prediction('production')->actual_days, 0.1);
    }

    public function test_hooks_do_nothing_for_a_manuscript_without_schedule_rows(): void
    {
        Notification::fake();
        $this->manuscript->update(['stage' => 'initial_assessment']);

        $this->actingAs($this->eic)
            ->post(route('eic.manuscripts.assess', $this->manuscript), ['decision' => 'approve'])
            ->assertSessionHas('success');

        $this->assertSame(0, StageSchedule::where('manuscript_id', $this->manuscript->id)->count());
    }
}