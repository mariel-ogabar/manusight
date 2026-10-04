<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\ScheduleAlert;
use App\Models\ScheduleChangeRequest;
use App\Models\StageSchedule;
use App\Models\SubjectArea;
use App\Models\User;
use App\Services\TimelineScheduler;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Phase 7: the refactored timeline-estimation-modal. Rendered directly, as in
 * TimelineModalPeerReviewTest. Covers who sees what; the routes behind the
 * buttons are covered by TimelineControllerTest.
 */
class TimelineModalScheduleTest extends TestCase
{
    use RefreshDatabase;

    private Manuscript $manuscript;
    private User $eic;
    private User $otherEic;
    private User $editor;
    private User $author;
    private TimelineScheduler $scheduler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->scheduler = app(TimelineScheduler::class);

        $this->eic      = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $this->otherEic = $this->makeUser('Omar', 'Eico', 'othereic@manusight.test', 'eic');
        $this->editor   = $this->makeUser('Edgar', 'Reyes', 'editor@manusight.test', 'editor');
        $this->author   = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $journal = Journal::create([
            'title' => 'Journal of Biology', 'abbreviation' => 'JOB-' . uniqid(), 'acronym' => 'JOB',
            'description' => 'Test journal.', 'ref_prefix' => 'JOB', 'ref_year' => (string) now()->year,
            'ref_digits' => 4, 'eic_id' => $this->eic->id, 'is_active' => true,
        ]);

        $this->manuscript = Manuscript::create([
            'user_id' => $this->author->id, 'journal_id' => $journal->id, 'reference_no' => 'JOB-' . uniqid(),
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
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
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

    private function render(?Authenticatable $as)
    {
        $test = $as ? $this->actingAs($as) : $this;

        return $test->blade('<x-timeline-estimation-modal :manuscript="$manuscript" />', ['manuscript' => $this->manuscript->fresh()]);
    }

    private function row(string $stage): StageSchedule
    {
        return StageSchedule::where('manuscript_id', $this->manuscript->id)->where('stage', $stage)->firstOrFail();
    }

    public function test_scheduled_publication_is_the_last_stages_scheduled_end(): void
    {
        $end = $this->row('publication')->scheduled_end_date->format('F j, Y');

        $view = $this->render($this->editor);

        $view->assertSee('Scheduled Publication');
        $view->assertSee($end);
        $view->assertSee('ML-only projection');
        $view->assertSee('ML Estimate');
        $view->assertSee('Scheduled Dates');
        $view->assertDontSee('Variance');
    }

    public function test_a_manuscript_without_schedule_rows_keeps_the_ml_only_view(): void
    {
        StageSchedule::where('manuscript_id', $this->manuscript->id)->delete();

        $view = $this->render($this->eic);

        $view->assertDontSee('Scheduled Publication');
        $view->assertDontSee('timelineSchedule');
        $view->assertSee('Variance');
    }

    public function test_only_the_journals_own_eic_gets_the_controls(): void
    {
        $this->render($this->eic)
            ->assertSee('Save schedule')
            ->assertSee('timelineSchedule')
            ->assertSee('Adjust Peer Review');

        foreach ([$this->otherEic, $this->editor, $this->author] as $user) {
            $this->render($user)
                ->assertDontSee('Save schedule')
                ->assertDontSee('timelineSchedule')
                ->assertDontSee('Adjust Peer Review')
                ->assertDontSee('Lock Peer Review');
        }
    }

    public function test_authors_see_scheduled_and_actual_only(): void
    {
        $this->scheduler->adjust($this->manuscript, 'peer_review', 18, null, $this->eic, 'Reviewers are slow');
        ScheduleAlert::create(['manuscript_id' => $this->manuscript->id, 'stage' => 'peer_review', 'type' => 'at_risk', 'message' => 'x']);

        $view = $this->render($this->author);

        $view->assertSee('Scheduled Publication');
        $view->assertSee('Scheduled');
        $view->assertSee('Actual');
        $view->assertDontSee('ML Estimate');
        $view->assertDontSee('ML-only projection');
        $view->assertDontSee('Prediction Information');
        $view->assertDontSee('Schedule history');
        $view->assertDontSee('Reviewers are slow');
        $view->assertDontSee('At risk');
    }

    public function test_the_ml_update_banner_is_for_the_eic_only(): void
    {
        $this->row('peer_review')->update(['ml_estimated_duration' => 11, 'previous_ml_estimated_duration' => 14, 'ml_update_pending' => true]);

        // 11 days is shorter than the 14-day schedule, so this is the "updated estimate" variant.
        $this->render($this->eic)
            ->assertSee('UPDATED ML ESTIMATE')
            ->assertSee('changed from 14 to 11 days')
            ->assertSee('Apply ML update')
            ->assertSee('Keep current schedule')
            ->assertSee('Adjust');

        $this->render($this->editor)->assertDontSee('UPDATED ML ESTIMATE')->assertDontSee('Apply ML update');
        $this->render($this->author)->assertDontSee('UPDATED ML ESTIMATE');
    }

    public function test_badges_for_adjusted_shifted_locked_skipped_and_overdue(): void
    {
        $this->scheduler->adjust($this->manuscript, 'peer_review', 18, null, $this->eic, 'Slow reviewers');
        $this->scheduler->lock($this->manuscript, 'production', $this->eic);
        $this->scheduler->skipStage($this->manuscript, 'revision');

        Carbon::setTestNow($this->row('peer_review')->scheduled_end_date->copy()->addDays(3)->setTime(9, 0));
        ScheduleAlert::create(['manuscript_id' => $this->manuscript->id, 'stage' => 'peer_review', 'type' => 'overdue', 'message' => 'x']);

        $view = $this->render($this->editor);

        $view->assertSee('Adjusted');
        $view->assertSee('Locked');
        $view->assertSee('Skipped');
        $view->assertSee('Overdue 3 d');
        $view->assertSee('Shifted');
    }

    public function test_schedule_history_is_shown_to_staff_but_not_authors(): void
    {
        $this->scheduler->adjust($this->manuscript, 'peer_review', 18, null, $this->eic, 'Slow reviewers');

        $this->render($this->editor)->assertSee('Schedule history')->assertSee('Slow reviewers')->assertSee('14 &rarr; 18 days', false);
        $this->render($this->author)->assertDontSee('Schedule history');
    }

    public function test_pending_requests_can_be_decided_by_the_eic_only(): void
    {
        ScheduleChangeRequest::create([
            'manuscript_id' => $this->manuscript->id, 'stage' => 'peer_review', 'requested_by' => $this->editor->id,
            'proposed_duration' => 20, 'reason' => 'Second reviewer withdrew', 'status' => ScheduleChangeRequest::STATUS_PENDING,
        ]);

        $this->render($this->eic)
            ->assertSee('Pending change requests')
            ->assertSee('Second reviewer withdrew')
            ->assertSee('Approve')
            ->assertSee('Decline');

        $this->render($this->editor)->assertDontSee('Pending change requests')->assertDontSee('Second reviewer withdrew');
        $this->render($this->otherEic)->assertDontSee('Pending change requests');
    }

    public function test_the_controls_point_at_the_phase_4_routes(): void
    {
        // @js escapes slashes inside the JSON config, so compare with backslashes removed.
        $html = str_replace('\\', '', (string) $this->render($this->eic));

        foreach (['preview' => '__STAGE__', 'apply-ml' => '__STAGE__', 'keep' => '__STAGE__'] as $action => $slot) {
            $this->assertStringContainsString(route('eic.manuscripts.timeline.' . $action, [$this->manuscript, $slot]), $html);
        }
        $this->assertStringContainsString(route('eic.manuscripts.timeline.requests.approve', [$this->manuscript, '__REQ__']), $html);
    }
}