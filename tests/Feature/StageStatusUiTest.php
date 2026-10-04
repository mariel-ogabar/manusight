<?php

namespace Tests\Feature;

use App\Enums\StageStatus;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\StageSchedule;
use App\Models\SubjectArea;
use App\Models\User;
use App\Services\Monitoring\StageStatusPresenter;
use App\Services\TimelineScheduler;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Phase 7 (UI): status badge, countdown, blocked reason, View Details and the
 * TIMELINE RISK / UPDATED ML ESTIMATE card. Baseline schedule from 2026-10-01
 * with durations 3, 14, 7, 5, 2:
 *   initial_assessment 10-01..10-03   peer_review 10-04..10-17
 */
class StageStatusUiTest extends TestCase
{
    use RefreshDatabase;

    private Manuscript $manuscript;
    private User $eic;
    private User $editor;
    private User $author;
    private TimelineScheduler $scheduler;
    private StageStatusPresenter $presenter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->scheduler = app(TimelineScheduler::class);
        $this->presenter = app(StageStatusPresenter::class);

        $this->eic    = $this->makeUser('Elena', 'eic@manusight.test', 'eic');
        $this->editor = $this->makeUser('Edgar', 'editor@manusight.test', 'editor');
        $this->author = $this->makeUser('Andres', 'author@manusight.test', 'author');

        $journal = Journal::create([
            'title' => 'Journal of Biology', 'abbreviation' => 'JOB-' . uniqid(), 'acronym' => 'JOB',
            'description' => 'Test journal.', 'ref_prefix' => 'JOB', 'ref_year' => (string) now()->year,
            'ref_digits' => 4, 'eic_id' => $this->eic->id, 'is_active' => true,
        ]);

        $this->manuscript = Manuscript::create([
            'user_id' => $this->author->id, 'journal_id' => $journal->id, 'reference_no' => 'JOB-' . uniqid(),
            'title' => 'A Study on Something Biological', 'abstract' => 'Test abstract.',
            'subject_area_id' => SubjectArea::create(['name' => 'Biology'])->id, 'page_count' => 10,
            'stage' => 'peer_review', 'assigned_editor_id' => $this->editor->id,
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

    private function makeUser(string $first, string $email, string $role): User
    {
        $user = User::create([
            'first_name' => $first, 'last_name' => 'Test', 'email' => $email,
            'password' => Hash::make('Demo1234!'), 'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function row(string $stage): StageSchedule
    {
        return StageSchedule::where('manuscript_id', $this->manuscript->id)->where('stage', $stage)->firstOrFail();
    }

    private function render(?Authenticatable $as)
    {
        $test = $as ? $this->actingAs($as) : $this;

        return $test->blade('<x-timeline-estimation-modal :manuscript="$manuscript" />', ['manuscript' => $this->manuscript->fresh()]);
    }

    // ------------------------------------------------------------ presenter

    public function test_an_overdue_stage_shows_how_many_days_overdue(): void
    {
        $this->row('peer_review')->update(['status' => 'overdue']);

        $p = $this->presenter->present($this->row('peer_review')->fresh(), null, CarbonImmutable::parse('2026-10-20'));

        $this->assertSame('overdue', $p['status']);
        $this->assertSame('Overdue', $p['label']);
        $this->assertSame(3, $p['days_overdue']);
        $this->assertSame('3 days overdue', $p['countdown']);
        $this->assertStringContainsString('red', $p['badge']);
    }

    public function test_one_day_overdue_is_singular(): void
    {
        $this->row('peer_review')->update(['status' => 'overdue']);

        $p = $this->presenter->present($this->row('peer_review')->fresh(), null, CarbonImmutable::parse('2026-10-18'));

        $this->assertSame('1 day overdue', $p['countdown']);
    }

    public function test_the_countdown_for_an_active_stage(): void
    {
        $row = $this->row('peer_review');
        $row->update(['actual_start_date' => '2026-10-04']);
        $row = $row->fresh();

        $this->assertSame('Due today', $this->presenter->present($row, null, CarbonImmutable::parse('2026-10-17'))['countdown']);
        $this->assertSame('Due tomorrow', $this->presenter->present($row, null, CarbonImmutable::parse('2026-10-16'))['countdown']);
        $this->assertSame('3 days left', $this->presenter->present($row, null, CarbonImmutable::parse('2026-10-14'))['countdown']);
        $this->assertSame('Day 11 of 14', $this->presenter->present($row, null, CarbonImmutable::parse('2026-10-14'))['day_label']);
    }

    public function test_a_blocked_stage_has_a_reason_and_no_countdown_and_is_never_overdue(): void
    {
        $this->row('peer_review')->update(['status' => 'blocked']);
        $evaluation = new \App\Services\Monitoring\StageEvaluation(
            'peer_review', StageStatus::BLOCKED, 'author', ['Waiting for the author to confirm the agreement.'],
            [], 'Waiting for the author to confirm the agreement.',
        );

        $p = $this->presenter->present($this->row('peer_review')->fresh(), $evaluation, CarbonImmutable::parse('2026-12-01'));

        $this->assertSame('blocked', $p['status']);
        $this->assertNull($p['countdown']);
        $this->assertNull($p['days_overdue']);
        $this->assertSame('Waiting for the author to confirm the agreement.', $p['blocked_reason']);
    }

    public function test_completed_and_skipped_stages_show_no_countdown(): void
    {
        $this->scheduler->markCompleted($this->manuscript, 'initial_assessment', CarbonImmutable::parse('2026-10-02'));
        $this->row('initial_assessment')->update(['status' => 'overdue']); // stale cache

        $done = $this->presenter->present($this->row('initial_assessment')->fresh(), null, CarbonImmutable::parse('2026-12-01'));
        $this->assertSame('completed', $done['status']);
        $this->assertNull($done['countdown']);

        $this->scheduler->skipStage($this->manuscript, 'revision');
        $skipped = $this->presenter->present($this->row('revision')->fresh(), null, CarbonImmutable::parse('2026-12-01'));
        $this->assertFalse($skipped['show']);
        $this->assertNull($skipped['countdown']);
    }

    public function test_the_ml_card_variant_follows_the_new_estimate(): void
    {
        $row = $this->row('peer_review');

        $row->update(['ml_estimated_duration' => 11, 'previous_ml_estimated_duration' => 14, 'ml_update_pending' => true]);
        $shorter = $this->presenter->mlCard($row->fresh());
        $this->assertSame('shorter', $shorter['kind']);
        $this->assertSame('UPDATED ML ESTIMATE', $shorter['title']);
        $this->assertEquals([14.0, 11.0, 14], [$shorter['previous'], $shorter['new'], $shorter['scheduled']]);

        $row->update(['ml_estimated_duration' => 18, 'previous_ml_estimated_duration' => 14]);
        $risk = $this->presenter->mlCard($row->fresh());
        $this->assertSame('risk', $risk['kind']);
        $this->assertSame('TIMELINE RISK', $risk['title']);

        $row->update(['ml_update_pending' => false]);
        $this->assertNull($this->presenter->mlCard($row->fresh()));
    }

    // ------------------------------------------------------------ the modal

    public function test_the_modal_shows_the_status_badge_countdown_and_view_details(): void
    {
        Carbon::setTestNow('2026-10-20 09:00:00');
        $this->row('peer_review')->update(['status' => 'overdue']);

        $this->render($this->eic)
            ->assertSee('Overdue')
            ->assertSee('days overdue')
            ->assertSee('View details')
            ->assertSee('data-details="peer_review"', false);
    }

    public function test_the_detail_panel_shows_the_original_deadline_after_an_extension(): void
    {
        $this->scheduler->adjust($this->manuscript, 'peer_review', 17, null, $this->eic, 'More time');
        Carbon::setTestNow('2026-10-10 09:00:00');

        $this->render($this->eic)
            ->assertSee('Original deadline')
            ->assertSee('Oct 17, 2026')
            ->assertSee('Current deadline')
            ->assertSee('Oct 20, 2026');
    }

    public function test_a_longer_ml_estimate_shows_timeline_risk_with_adjust_for_the_eic_only(): void
    {
        $this->row('peer_review')->update(['ml_estimated_duration' => 18, 'previous_ml_estimated_duration' => 14, 'ml_update_pending' => true]);

        $this->render($this->eic)
            ->assertSee('TIMELINE RISK')
            ->assertSee('data-ml-card="risk"', false)
            ->assertSee('Apply ML update')
            ->assertSee('Keep current schedule')
            ->assertSee('Adjust');

        $this->render($this->editor)->assertDontSee('TIMELINE RISK');
        $this->render($this->author)->assertDontSee('TIMELINE RISK');
    }

    public function test_authors_see_the_status_but_not_the_internal_reasons(): void
    {
        Carbon::setTestNow('2026-10-20 09:00:00');
        $this->row('peer_review')->update(['status' => 'overdue']);

        $view = $this->render($this->author);

        $view->assertSee('Overdue');
        $view->assertSee('days overdue');
        $view->assertDontSee('ML Estimate');
    }

    public function test_a_manuscript_without_a_schedule_still_renders_the_original_table(): void
    {
        StageSchedule::where('manuscript_id', $this->manuscript->id)->delete();

        $this->render($this->eic)
            ->assertSee('Timeline Estimation')
            ->assertDontSee('View details');
    }
}
