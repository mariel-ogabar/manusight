<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\SubjectArea;
use App\Models\User;
use App\Notifications\ManuscriptNotification;
use App\Services\MlPredictionService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Covers RF-3 (revision-stage duration prediction) end to end:
 *
 *   1. Early creation      — predictRevisionEarly(), direct service call,
 *                             mirroring MlPredictionServiceTest's RF-1 case.
 *   2. Minor revision recalc — EicDashboardController::submitFinalDecision()
 *                             with decision=minor_revision, hit as a real
 *                             HTTP request so the controller wiring (Steps
 *                             7-8) is exercised, not just the service.
 *   3. Major revision recalc — same endpoint, decision=major_revision.
 *   4. Resubmission ground truth — ManuscriptController::storeRevision(),
 *                             asserts actual_revision_days/actual_days are
 *                             backfilled and that NO prediction call fires
 *                             (leakage guard).
 *   5. ML API failure non-blocking — recalc endpoint returns 500; the
 *                             MlPrediction row must stay untouched but
 *                             revision_started_at must still be set (a
 *                             flaky ML service must never block the
 *                             editorial decision itself).
 *   6. Second-episode timestamp reset — the guard in submitFinalDecision()
 *                             (is_null(revision_started_at) ||
 *                             revision_completed_at) must give a fresh
 *                             revision_started_at when a manuscript is
 *                             sent back to Revision a second time.
 *
 * Cases 2, 3, 4, 6 deliberately go through the real routes rather than
 * calling controller methods directly, since the business logic under
 * test (the episode guard, the leakage guard) lives in the controllers,
 * not in MlPredictionService.
 */
class MlPredictionRf3Test extends TestCase
{
    use RefreshDatabase;

    private SubjectArea $subjectArea;
    private User $eic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        Notification::fake();
        Storage::fake('public');

        $this->subjectArea = SubjectArea::create(['name' => 'Artificial Intelligence']);
        $this->eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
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

    /**
     * Manuscript sitting in peer_review, ready to receive a final
     * decision — the state submitFinalDecision() expects.
     */
    private function makeManuscriptInPeerReview(array $overrides = []): Manuscript
    {
        $journal = Journal::create([
            'title' => 'Journal of Education',
            'abbreviation' => 'JOE-' . uniqid(),
            'acronym' => 'JOE',
            'description' => 'Test journal.',
            'ref_prefix' => 'JOE',
            'ref_year' => (string) now()->year,
            'ref_digits' => 4,
            'eic_id' => $this->eic->id,
            'is_active' => true,
        ]);
        $author = $this->makeUser('Andres', 'Cruz', 'author-' . uniqid() . '@manusight.test', 'author');

        return Manuscript::create(array_merge([
            'user_id' => $author->id,
            'journal_id' => $journal->id,
            'reference_no' => 'JOE-' . uniqid(),
            'title' => 'Test Manuscript',
            'abstract' => 'Test abstract.',
            'subject_area_id' => $this->subjectArea->id,
            'page_count' => 12,
            'stage' => 'peer_review',
            'current_round' => 1,
            'actual_peer_review_days' => null,
        ], $overrides));
    }

    private function makeRevisionPredictionRow(Manuscript $manuscript): MlPrediction
    {
        return MlPrediction::create([
            'manuscript_id' => $manuscript->id,
            'stage' => 'revision',
            'model_version' => MlPrediction::RF3_EARLY_MODEL_VERSION,
            'input_features' => [
                'subject_area' => 'Artificial Intelligence',
                'page_count' => $manuscript->page_count,
            ],
        ]);
    }

    // ------------------------------------------------------------------
    // Test 1 — Early creation
    // ------------------------------------------------------------------

    public function test_rf3_early_successful_call_fills_in_predicted_days(): void
    {
        Http::fake([
            '*/predict-revision-early' => Http::response([
                'predicted_duration_days' => 10.21,
                'model_version' => 'rf3_v1_early',
            ], 200),
        ]);

        $manuscript = $this->makeManuscriptInPeerReview();
        $prediction = $this->makeRevisionPredictionRow($manuscript);

        app(MlPredictionService::class)->predictRevisionEarly($prediction);

        $prediction->refresh();
        $this->assertEquals('10.21', $prediction->predicted_days);
        $this->assertEquals('rf3_v1_early', $prediction->model_version);
        $this->assertNotNull($prediction->predicted_at);
    }

    // ------------------------------------------------------------------
    // Test 2 — Minor revision recalc
    // ------------------------------------------------------------------

    public function test_minor_revision_decision_recalculates_and_starts_revision_episode(): void
    {
        Http::fake([
            '*/predict-revision-recalc' => Http::response([
                'predicted_duration_days' => 12.32,
                'model_version' => 'rf3_v1_recalc',
            ], 200),
        ]);

        $manuscript = $this->makeManuscriptInPeerReview();
        $prediction = $this->makeRevisionPredictionRow($manuscript);
        // Simulate the early estimate having already succeeded at
        // submission time (ManuscriptController::store() calls
        // predictRevisionEarly() immediately), so there is something for
        // predictRevision() to snapshot into early_prediction.
        $prediction->update([
            'predicted_days' => 10.21,
            'model_version' => MlPrediction::RF3_EARLY_MODEL_VERSION,
            'predicted_at' => now()->subDay(),
        ]);

        $reviewer = $this->makeUser('Rey', 'Santos', 'reviewer-' . uniqid() . '@manusight.test', 'reviewer');
        $manuscript->reviewers()->attach($reviewer->id, ['round' => 1, 'status' => 'completed']);

        $response = $this->actingAs($this->eic)->post(
            route('eic.manuscripts.final-decision', $manuscript),
            ['decision' => 'minor_revision', 'remarks' => 'Please address reviewer comments.']
        );

        $response->assertRedirect();

        $manuscript->refresh();
        $this->assertEquals('revision', $manuscript->stage);
        $this->assertNotNull($manuscript->revision_started_at);
        $this->assertNull($manuscript->revision_completed_at);

        $prediction = MlPrediction::where('manuscript_id', $manuscript->id)
            ->where('stage', 'revision')
            ->first();

        $this->assertEquals('12.32', $prediction->predicted_days);
        $this->assertEquals('rf3_v1_recalc', $prediction->model_version);
        $this->assertEquals('minor_revision', $prediction->input_features['current_prediction_inputs']['revision_type']);
        $this->assertEquals(1, $prediction->input_features['current_prediction_inputs']['reviewer_count']);
        $this->assertEquals(10.21, (float) $prediction->input_features['early_prediction']['predicted_days']);
        $this->assertEquals(MlPrediction::RF3_EARLY_MODEL_VERSION, $prediction->input_features['early_prediction']['model_version']);
    }

    // ------------------------------------------------------------------
    // Test 3 — Major revision recalc
    // ------------------------------------------------------------------

    public function test_major_revision_decision_recalculates_with_correct_revision_type(): void
    {
        Http::fake([
            '*/predict-revision-recalc' => Http::response([
                'predicted_duration_days' => 21.5,
                'model_version' => 'rf3_v1_recalc',
            ], 200),
        ]);

        $manuscript = $this->makeManuscriptInPeerReview();
        $this->makeRevisionPredictionRow($manuscript);

        $response = $this->actingAs($this->eic)->post(
            route('eic.manuscripts.final-decision', $manuscript),
            ['decision' => 'major_revision', 'remarks' => 'Substantial rework needed.']
        );

        $response->assertRedirect();

        $manuscript->refresh();
        $this->assertEquals('revision', $manuscript->stage);
        $this->assertNotNull($manuscript->revision_started_at);

        $prediction = MlPrediction::where('manuscript_id', $manuscript->id)
            ->where('stage', 'revision')
            ->first();

        $this->assertEquals('21.50', $prediction->predicted_days);
        $this->assertEquals('major_revision', $prediction->input_features['current_prediction_inputs']['revision_type']);
    }

    // ------------------------------------------------------------------
    // Test 4 — Resubmission ground truth, no prediction call
    // ------------------------------------------------------------------

    public function test_resubmission_backfills_actual_days_without_calling_ml_service(): void
    {
        Http::fake([
            '*/predict-revision-early' => Http::response(['predicted_duration_days' => 1, 'model_version' => 'x'], 200),
            '*/predict-revision-recalc' => Http::response(['predicted_duration_days' => 1, 'model_version' => 'x'], 200),
        ]);

        $manuscript = $this->makeManuscriptInPeerReview([
            'stage' => 'revision',
            'revision_started_at' => now()->subDays(5),
        ]);
        $prediction = $this->makeRevisionPredictionRow($manuscript);
        $prediction->update(['predicted_days' => 12.32, 'model_version' => 'rf3_v1_recalc', 'predicted_at' => now()->subDays(5)]);

        $response = $this->actingAs($manuscript->user)->post(
            route('author.manuscripts.upload-revision', $manuscript),
            [
                'files' => [
                    [
                        'file_type' => 'manuscript',
                        'file' => UploadedFile::fake()->create('revised.pdf', 100, 'application/pdf'),
                    ],
                ],
            ]
        );

        $response->assertRedirect();

        $manuscript->refresh();
        $this->assertNotNull($manuscript->revision_completed_at);
        $this->assertEquals('5.00', $manuscript->actual_revision_days);

        $prediction->refresh();
        $this->assertEquals('5.00', $prediction->actual_days);
        // predicted_days must be untouched by this ground-truth backfill
        $this->assertEquals('12.32', $prediction->predicted_days);

        // The whole point of Step 9: no ML call happens on resubmission.
        Http::assertNothingSent();
    }

    // ------------------------------------------------------------------
    // Test 5 — ML API failure is non-blocking
    // ------------------------------------------------------------------

    public function test_ml_service_failure_leaves_prediction_row_untouched_but_still_starts_episode(): void
    {
        Http::fake([
            '*/predict-revision-recalc' => Http::response(['error' => 'internal error'], 500),
        ]);

        $manuscript = $this->makeManuscriptInPeerReview();
        $prediction = $this->makeRevisionPredictionRow($manuscript);
        $prediction->update(['predicted_days' => 10.21, 'model_version' => 'rf3_v1_early', 'predicted_at' => now()]);

        $response = $this->actingAs($this->eic)->post(
            route('eic.manuscripts.final-decision', $manuscript),
            ['decision' => 'minor_revision', 'remarks' => 'Needs work.']
        );

        $response->assertRedirect();

        // The editorial decision itself must go through regardless.
        $manuscript->refresh();
        $this->assertEquals('revision', $manuscript->stage);
        $this->assertNotNull($manuscript->revision_started_at);

        // But the prediction row must be exactly as it was before the call.
        $prediction->refresh();
        $this->assertEquals('10.21', $prediction->predicted_days);
        $this->assertEquals('rf3_v1_early', $prediction->model_version);
    }

    // ------------------------------------------------------------------
    // Test 6 — Second-episode timestamp reset
    // ------------------------------------------------------------------

    public function test_second_revision_episode_gets_a_fresh_started_at(): void
    {
        Http::fake([
            '*/predict-revision-recalc' => Http::response([
                'predicted_duration_days' => 8.0,
                'model_version' => 'rf3_v1_recalc',
            ], 200),
        ]);

        // Manuscript already completed one Revision episode: back in
        // peer_review for a second round, with a closed-out prior episode.
        $manuscript = $this->makeManuscriptInPeerReview([
            'current_round' => 2,
            'revision_started_at' => now()->subDays(20),
            'revision_completed_at' => now()->subDays(13),
            'actual_revision_days' => 7.0,
        ]);
        $this->makeRevisionPredictionRow($manuscript);

        $response = $this->actingAs($this->eic)->post(
            route('eic.manuscripts.final-decision', $manuscript),
            ['decision' => 'minor_revision', 'remarks' => 'One more round.']
        );

        $response->assertRedirect();

        $manuscript->refresh();

        // Fresh episode: started_at reset to "now", completed_at cleared.
        $this->assertTrue($manuscript->revision_started_at->greaterThan(now()->subMinute()));
        $this->assertNull($manuscript->revision_completed_at);
    }
}