<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\SubjectArea;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Regression coverage for the RF-2 status document's Section 11 finding:
 * resources/views/components/timeline-estimation-modal.blade.php was
 * already stage-generic (it walks a fixed $mlStages map — including
 * 'peer_review' — against $manuscript->mlPredictions keyed by stage)
 * BEFORE any RF-2 backend work started, so no template change was needed
 * to surface predicted_days/actual_days/model_version for RF-2. These
 * tests pin that behavior down so a future refactor of the component (or
 * of how Sections 2/6/8/9 populate the row) can't silently break it
 * without a test failing.
 *
 * Renders the component directly via $this->blade() rather than going
 * through a full tracker page, since all five trackers
 * (author/editor/eic/reviewer/twg) include the exact same
 * <x-timeline-estimation-modal :manuscript="$manuscript" /> and none of
 * them add any RF-2-specific logic of their own.
 */
class TimelineModalPeerReviewTest extends TestCase
{
    use RefreshDatabase;

    private SubjectArea $subjectArea;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->subjectArea = SubjectArea::create(['name' => 'Biology']);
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

    private function makeJournal(User $eic): Journal
    {
        return Journal::create([
            'title' => 'Journal of Biology',
            'abbreviation' => 'JOB-' . uniqid(),
            'acronym' => 'JOB',
            'description' => 'Test journal.',
            'ref_prefix' => 'JOB',
            'ref_year' => (string) now()->year,
            'ref_digits' => 4,
            'eic_id' => $eic->id,
            'is_active' => true,
        ]);
    }

    private function makeManuscript(User $author, Journal $journal, array $overrides = []): Manuscript
    {
        return Manuscript::create(array_merge([
            'user_id' => $author->id,
            'journal_id' => $journal->id,
            'reference_no' => 'JOB-' . uniqid(),
            'title' => 'A Study on Something Biological',
            'abstract' => 'Test abstract.',
            'subject_area_id' => $this->subjectArea->id,
            'page_count' => 10,
            'stage' => 'initial_assessment',
        ], $overrides));
    }

    private function renderTimeline(Manuscript $manuscript)
    {
        return $this->blade(
            '<x-timeline-estimation-modal :manuscript="$manuscript" />',
            ['manuscript' => $manuscript->fresh()]
        );
    }

    public function test_completed_peer_review_stage_shows_estimated_actual_and_variance(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $manuscript = $this->makeManuscript($author, $journal, ['stage' => 'revision']);

        MlPrediction::create([
            'manuscript_id' => $manuscript->id,
            'stage' => 'peer_review',
            'model_version' => MlPrediction::RF2_RECALC_MODEL_VERSION,
            'input_features' => ['subject_area' => 'Biology', 'page_count' => 10],
            'predicted_days' => 8.5,
            'actual_days' => 12.0,
            'predicted_at' => now()->subDays(5),
        ]);

        $view = $this->renderTimeline($manuscript);

        $view->assertSee('Peer Review');
        $view->assertSee('8.5 days');
        $view->assertSee('12.0 days');
        $view->assertSee('+3.5 days');
    }

    public function test_in_progress_peer_review_stage_shows_estimate_with_no_actual_yet(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        // manuscripts.stage stays 'peer_review' for the whole span (Section
        // 1's confirmed trace) — the row's own actual_days being null is
        // what should drive "in progress", not a separate flag.
        $manuscript = $this->makeManuscript($author, $journal, ['stage' => 'peer_review']);

        MlPrediction::create([
            'manuscript_id' => $manuscript->id,
            'stage' => 'peer_review',
            'model_version' => MlPrediction::RF2_EARLY_MODEL_VERSION,
            'input_features' => ['subject_area' => 'Biology', 'page_count' => 10],
            'predicted_days' => 8.5,
            'predicted_at' => now()->subDays(1),
        ]);

        $view = $this->renderTimeline($manuscript);

        $view->assertSee('Peer Review');
        $view->assertSee('8.5 days');
        $view->assertSee('In Progress');
    }

    public function test_peer_review_stage_with_no_prediction_row_yet_renders_as_pending_without_error(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        // No ml_predictions rows at all — e.g. a manuscript submitted to a
        // journal with no EIC before this feature existed. The generic
        // $latestPredictionByStage->get('peer_review') lookup must fail
        // safely to null rather than error.
        $manuscript = $this->makeManuscript($author, $journal, ['stage' => 'initial_assessment']);

        $view = $this->renderTimeline($manuscript);

        $view->assertSee('Peer Review');
        $view->assertSee('Pending');
    }

    public function test_uses_the_latest_peer_review_prediction_when_multiple_stages_exist(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $manuscript = $this->makeManuscript($author, $journal, ['stage' => 'peer_review']);

        // Initial Assessment row alongside the Peer Review row — confirms
        // the component correctly keys by stage rather than just grabbing
        // whichever row it finds first.
        MlPrediction::create([
            'manuscript_id' => $manuscript->id,
            'stage' => 'initial_assessment',
            'model_version' => MlPrediction::RF1_MODEL_VERSION,
            'input_features' => ['subject_area' => 'Biology'],
            'predicted_days' => 3.0,
            'actual_days' => 2.5,
            'predicted_at' => now()->subDays(10),
        ]);

        MlPrediction::create([
            'manuscript_id' => $manuscript->id,
            'stage' => 'peer_review',
            'model_version' => MlPrediction::RF2_EARLY_MODEL_VERSION,
            'input_features' => ['subject_area' => 'Biology', 'page_count' => 10],
            'predicted_days' => 8.5,
            'predicted_at' => now()->subDays(1),
        ]);

        $view = $this->renderTimeline($manuscript);

        // The Initial Assessment row's own estimated/actual values.
        $view->assertSee('3.0 days');
        $view->assertSee('2.5 days');
        // The Peer Review row's estimate — not mixed up with the row above.
        $view->assertSee('8.5 days');
    }
}
