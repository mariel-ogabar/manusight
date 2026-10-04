<?php

namespace Tests\Feature;

use App\Enums\AlertType;
use App\Enums\StageStatus;
use App\Models\EditorialFeedback;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\StageSchedule;
use App\Models\SubjectArea;
use App\Models\User;
use App\Services\Monitoring\StageStatusEvaluator;
use App\Services\TimelineScheduler;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Phase 3: StageStatusEvaluator. Schedule (start Oct 1, ML 3/14/7/5/2):
 *   initial_assessment Oct 1-3, peer_review Oct 4-17, revision Oct 18-24,
 *   production Oct 25-29, publication Oct 30-31.
 */
class StageStatusEvaluatorTest extends TestCase
{
    use RefreshDatabase;

    private Manuscript $m;
    private User $eic;
    private User $editor;
    private TimelineScheduler $scheduler;
    private StageStatusEvaluator $evaluator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->scheduler = app(TimelineScheduler::class);
        $this->evaluator = app(StageStatusEvaluator::class);

        $this->eic    = $this->user('eic', 'eic');
        $this->editor = $this->user('editor', 'editor');
        $author       = $this->user('author', 'author');

        $journal = Journal::create([
            'title' => 'Journal of Biology', 'abbreviation' => 'JOB-' . uniqid(), 'acronym' => 'JOB',
            'description' => 'Test journal.', 'ref_prefix' => 'JOB', 'ref_year' => (string) now()->year,
            'ref_digits' => 4, 'eic_id' => $this->eic->id, 'is_active' => true,
        ]);

        $this->m = Manuscript::create([
            'user_id' => $author->id, 'journal_id' => $journal->id, 'reference_no' => 'JOB-' . uniqid(),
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
        $this->start('initial_assessment', '2026-10-01');
        $this->finish('initial_assessment', '2026-10-03');
        $this->start('peer_review', '2026-10-04');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $first, string $role): User
    {
        $u = User::create([
            'first_name' => ucfirst($first), 'last_name' => 'Test', 'email' => "$first-" . uniqid() . '@manusight.test',
            'password' => Hash::make('Demo1234!'), 'email_verified_at' => now(),
        ]);
        $u->assignRole($role);

        return $u;
    }

    private function start(string $stage, string $date): void
    {
        $this->scheduler->markStarted($this->m, $stage, CarbonImmutable::parse($date));
    }

    private function finish(string $stage, string $date, float $days = 2.0): void
    {
        $this->scheduler->markCompleted($this->m, $stage, CarbonImmutable::parse($date), $days);
    }

    private function eval(string $stage, string $date): \App\Services\Monitoring\StageEvaluation
    {
        $this->m->unsetRelation('stageSchedules');
        $this->m->load('stageSchedules');

        return $this->evaluator->evaluate($this->m, $stage, CarbonImmutable::parse($date));
    }

    private function invite(User $reviewer, string $status, string $responseDue, ?string $reviewDue = null): void
    {
        DB::table('manuscript_reviewer')->insert([
            'manuscript_id' => $this->m->id, 'reviewer_id' => $reviewer->id, 'round' => 1, 'status' => $status,
            'response_due_date' => $responseDue, 'review_due_date' => $reviewDue ?? '2026-10-16',
        ]);
    }

    // ------------------------------------------------------------------

    public function test_completed_stage_is_completed(): void
    {
        $this->assertSame(StageStatus::COMPLETED, $this->eval('initial_assessment', '2026-10-05')->status);
    }

    public function test_an_early_active_stage_with_reviews_in_flight_is_on_track(): void
    {
        $this->invite($this->user('rev', 'reviewer'), 'in_progress', '2026-10-05');

        $e = $this->eval('peer_review', '2026-10-06');

        $this->assertSame(StageStatus::ON_TRACK, $e->status);
        $this->assertSame('Day 3 of 14', $e->dayLabel);
    }

    public function test_deadline_approaching_urgent_and_due_today(): void
    {
        $this->invite($this->user('rev', 'reviewer'), 'review_submitted', '2026-10-05');

        $approaching = $this->eval('peer_review', '2026-10-14'); // 3 days left
        $this->assertSame(StageStatus::APPROACHING_DEADLINE, $approaching->status);
        $this->assertSame(3, $approaching->daysRemaining);
        $this->assertTrue($approaching->has(AlertType::APPROACHING_DEADLINE));
        $this->assertFalse($approaching->urgent);

        $urgent = $this->eval('peer_review', '2026-10-16'); // 1 day left
        $this->assertTrue($urgent->urgent);
        $this->assertTrue($urgent->has(AlertType::DEADLINE_URGENT));

        $today = $this->eval('peer_review', '2026-10-17');
        $this->assertTrue($today->dueToday);
        $this->assertStringContainsString('due today', implode(' ', $today->reasons));
    }

    public function test_thresholds_come_from_config(): void
    {
        $this->invite($this->user('rev', 'reviewer'), 'review_submitted', '2026-10-05');
        config(['timeline.approaching_days' => 6]);

        $this->assertSame(StageStatus::APPROACHING_DEADLINE, $this->eval('peer_review', '2026-10-11')->status);
    }

    public function test_overdue_reports_days_and_wins_over_everything_but_blocked_and_completed(): void
    {
        $e = $this->eval('peer_review', '2026-10-20');

        $this->assertSame(StageStatus::OVERDUE, $e->status);
        $this->assertSame(3, $e->daysOverdue);
        $this->assertTrue($e->has(AlertType::OVERDUE));
    }

    public function test_at_risk_when_under_twenty_percent_of_the_schedule_remains(): void
    {
        $this->invite($this->user('rev', 'reviewer'), 'review_submitted', '2026-10-05');

        $e = $this->eval('peer_review', '2026-10-15'); // 2 days left of 14 (< 2.8)

        $this->assertTrue($e->has(AlertType::AT_RISK));
        $this->assertSame(StageStatus::AT_RISK, $e->status);
    }

    public function test_peer_review_is_at_risk_when_reviews_lag_behind_the_calendar(): void
    {
        $this->invite($this->user('r1', 'reviewer'), 'in_progress', '2026-10-05');
        $this->invite($this->user('r2', 'reviewer'), 'in_progress', '2026-10-05');

        // Day 8 of 14 = 57% used, 0 of 2 reviews submitted (gap > 25%)
        $e = $this->eval('peer_review', '2026-10-12');

        $this->assertSame(StageStatus::AT_RISK, $e->status);
        $this->assertStringContainsString('0 of 2 reviews', implode(' ', $e->reasons));
    }

    public function test_silent_invited_reviewer_means_awaiting_the_editor(): void
    {
        $silent = $this->user('silent', 'reviewer');
        $this->invite($silent, 'invited', '2026-10-08');
        $this->invite($this->user('ok', 'reviewer'), 'in_progress', '2026-10-08');

        $e = $this->eval('peer_review', '2026-10-09');

        $this->assertSame(StageStatus::AWAITING_ACTION, $e->status);
        $this->assertSame('editor', $e->responsibleRole);
        $this->assertTrue($e->has(AlertType::REVIEWER_NO_RESPONSE));
        $this->assertSame([$silent->id], $e->findings[0]['meta']['reviewer_ids']);
    }

    public function test_no_reviewers_yet_means_awaiting_the_editor_and_no_editor_means_awaiting_the_eic(): void
    {
        $this->assertSame('editor', $this->eval('peer_review', '2026-10-06')->responsibleRole);
        $this->assertSame(StageStatus::AWAITING_ACTION, $this->eval('peer_review', '2026-10-06')->status);

        $this->m->update(['assigned_editor_id' => null]);
        $e = $this->eval('peer_review', '2026-10-06');

        $this->assertSame('eic', $e->responsibleRole);
        $this->assertStringContainsString('assign an editor', $e->reasons[0]);
    }

    public function test_overdue_outranks_awaiting_action(): void
    {
        $this->invite($this->user('silent', 'reviewer'), 'invited', '2026-10-08');

        $this->assertSame(StageStatus::OVERDUE, $this->eval('peer_review', '2026-10-20')->status);
    }

    // ---- Blocked ------------------------------------------------------

    private function waitForAgreement(): void
    {
        // Rewind to "EIC approved, author has not confirmed the agreement".
        StageSchedule::where('manuscript_id', $this->m->id)->where('stage', 'peer_review')->update(['actual_start_date' => null]);
        $this->m->update(['stage' => 'initial_assessment', 'assigned_editor_id' => null, 'agreement_confirmed_at' => null]);
        EditorialFeedback::create([
            'manuscript_id' => $this->m->id, 'user_id' => $this->eic->id, 'role_type' => 'eic',
            'recommendation' => 'approve', 'remarks' => 'Approved.',
        ]);
    }

    public function test_peer_review_is_blocked_by_the_author_agreement_and_never_overdue_or_late(): void
    {
        $this->waitForAgreement();

        // Far past the 2-day late-start grace, and past the stage end.
        $e = $this->eval('peer_review', '2026-10-25');

        $this->assertSame(StageStatus::BLOCKED, $e->status);
        $this->assertSame('author', $e->responsibleRole);
        $this->assertStringContainsString('Author Agreement', $e->blockedReason);
        $this->assertFalse($e->has(AlertType::OVERDUE));
        $this->assertFalse($e->has(AlertType::LATE_START));
        $this->assertTrue($e->has(AlertType::AGREEMENT_PENDING));
    }

    public function test_confirming_the_agreement_unblocks_peer_review(): void
    {
        $this->waitForAgreement();
        $this->m->update(['agreement_confirmed_at' => now(), 'stage' => 'peer_review']);

        $this->assertNotSame(StageStatus::BLOCKED, $this->eval('peer_review', '2026-10-05')->status);
    }

    public function test_production_is_blocked_during_twg_endorsement_and_publication_until_production_completes(): void
    {
        $this->finish('peer_review', '2026-10-14');
        $this->m->update(['stage' => 'twg_endorsement']);

        $production = $this->eval('production', '2026-10-30');
        $this->assertSame(StageStatus::BLOCKED, $production->status);
        $this->assertFalse($production->has(AlertType::LATE_START));

        $this->m->update(['stage' => 'publication']);
        $this->start('production', '2026-10-15');
        $this->assertSame(StageStatus::BLOCKED, $this->eval('publication', '2026-10-20')->status);
    }

    // ---- Other stages -------------------------------------------------

    public function test_initial_assessment_awaits_the_eic_until_feedback_exists(): void
    {
        $m2 = Manuscript::create([
            'user_id' => $this->m->user_id, 'journal_id' => $this->m->journal_id, 'reference_no' => 'JOB-' . uniqid(),
            'title' => 'Second', 'abstract' => 'x', 'subject_area_id' => $this->m->subject_area_id, 'page_count' => 5,
            'stage' => 'initial_assessment',
        ]);
        $this->scheduler->initialize($m2, CarbonImmutable::parse('2026-10-01'));
        $this->scheduler->markStarted($m2, 'initial_assessment', CarbonImmutable::parse('2026-10-01'));
        $m2->load('stageSchedules');

        $e = $this->evaluator->evaluate($m2, 'initial_assessment', CarbonImmutable::parse('2026-10-02'));

        $this->assertSame(StageStatus::AWAITING_ACTION, $e->status);
        $this->assertSame('eic', $e->responsibleRole);
    }

    public function test_revision_uses_the_author_deadline_from_the_eic_feedback(): void
    {
        $this->finish('peer_review', '2026-10-10');
        $this->m->update(['stage' => 'revision']);
        $this->start('revision', '2026-10-11');
        EditorialFeedback::create([
            'manuscript_id' => $this->m->id, 'user_id' => $this->eic->id, 'role_type' => 'eic',
            'recommendation' => 'revision', 'deadline' => '2026-10-15 00:00:00',
        ]);

        $e = $this->eval('revision', '2026-10-17');

        $this->assertSame(StageStatus::OVERDUE, $e->status);
        $this->assertSame(2, $e->daysOverdue);
        $this->assertSame('author', $e->responsibleRole);
    }

    public function test_production_maps_each_substage_to_the_responsible_role(): void
    {
        $this->finish('peer_review', '2026-10-10');
        $this->m->update(['stage' => 'production']);
        $this->start('production', '2026-10-11');

        foreach ([
            ['copyediting_substage', 'awaiting_copyeditor', 'twg_coordinator'],
            ['copyediting_substage', 'pending_author', 'author'],
            ['copyediting_substage', 'returned_to_twg', 'twg_coordinator'],
        ] as [$col, $value, $role]) {
            $this->m->update([$col => $value]);
            $e = $this->eval('production', '2026-10-12');
            $this->assertSame(StageStatus::AWAITING_ACTION, $e->status, $value);
            $this->assertSame($role, $e->responsibleRole, $value);
        }

        // Copyeditor actively working: nobody is "awaited".
        $this->m->update(['copyediting_substage' => 'in_review']);
        $this->assertSame(StageStatus::ON_TRACK, $this->eval('production', '2026-10-12')->status);

        // Final proof with the author.
        $this->m->update(['copyediting_substage' => 'completed', 'typesetting_substage' => 'completed', 'final_proof_substage' => 'pending_author_review']);
        $this->assertSame('author', $this->eval('production', '2026-10-12')->responsibleRole);
    }

    public function test_publication_without_an_issue_awaits_the_twg_coordinator(): void
    {
        $this->finish('peer_review', '2026-10-10');
        $this->finish('production', '2026-10-12');
        $this->m->update(['stage' => 'publication']);
        $this->start('publication', '2026-10-13');

        $e = $this->eval('publication', '2026-10-14');

        $this->assertSame(StageStatus::AWAITING_ACTION, $e->status);
        $this->assertSame('twg_coordinator', $e->responsibleRole);
    }

    // ---- ML risk ------------------------------------------------------

    public function test_ml_risk_distinguishes_a_longer_from_a_shorter_estimate(): void
    {
        $row = StageSchedule::where('manuscript_id', $this->m->id)->where('stage', 'peer_review')->first();

        $row->update(['ml_update_pending' => true, 'previous_ml_estimated_duration' => 14, 'ml_estimated_duration' => 18]);
        $risk = $this->eval('peer_review', '2026-10-06')->mlRisk;
        $this->assertSame('risk', $risk['kind']);
        $this->assertSame([18, 14], [$risk['new'], $risk['scheduled']]);

        $row->update(['ml_estimated_duration' => 11]);
        $shorter = $this->eval('peer_review', '2026-10-06')->mlRisk;
        $this->assertSame('shorter', $shorter['kind']);
        $this->assertSame(11, $shorter['new']);

        $row->update(['ml_update_pending' => false]);
        $this->assertNull($this->eval('peer_review', '2026-10-06')->mlRisk);
    }

    // ---- Purity -------------------------------------------------------

    public function test_a_rejected_manuscript_has_no_evaluations_and_nothing_is_written(): void
    {
        EditorialFeedback::create([
            'manuscript_id' => $this->m->id, 'user_id' => $this->eic->id, 'role_type' => 'eic', 'recommendation' => 'reject',
        ]);
        $before = StageSchedule::orderBy('position')->get()->toArray();

        $this->m->load('stageSchedules');
        $this->assertSame([], $this->evaluator->evaluateAll($this->m, CarbonImmutable::parse('2026-11-30')));
        $this->assertSame($before, StageSchedule::orderBy('position')->get()->toArray());
    }

    public function test_evaluating_never_writes_to_the_database(): void
    {
        $before = StageSchedule::orderBy('position')->get()->toArray();

        $this->eval('peer_review', '2026-11-30');

        $this->assertSame($before, StageSchedule::orderBy('position')->get()->toArray());
    }
}
