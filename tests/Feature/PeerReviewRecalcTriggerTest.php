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
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Exercises EditorController::assignReviewers() to lock in RF-2's
 * recalculation trigger (Section 9): it must fire exactly once, sharing
 * the same guard as reviewer_assigned_at, and overwrite the single
 * stage='peer_review' ml_predictions row IN PLACE — never adding a second
 * row — while preserving whatever was on the row beforehand inside
 * input_features['early_prediction'] (Sections 5 & 6's "option b" storage
 * decision).
 *
 * Companion to ReviewerAssignmentGapTest, which covers reviewer_assigned_at
 * itself via the same guard, and MlPredictionServiceTest, which covers
 * MlPredictionService's HTTP fail-safety in isolation.
 */
class PeerReviewRecalcTriggerTest extends TestCase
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

    private function makeManuscript(User $author, Journal $journal): Manuscript
    {
        return Manuscript::create([
            'user_id' => $author->id,
            'journal_id' => $journal->id,
            'reference_no' => 'JOB-' . uniqid(),
            'title' => 'A Study on Something Biological',
            'abstract' => 'Test abstract.',
            'subject_area_id' => $this->subjectArea->id,
            'page_count' => 10,
            'stage' => 'peer_review',
            // Required for $isFirstReviewerAssignment to be true.
            'initial_assessment_completed_at' => now()->subDays(2),
        ]);
    }

    private function makeEarlyPrediction(Manuscript $manuscript): MlPrediction
    {
        return MlPrediction::create([
            'manuscript_id' => $manuscript->id,
            'stage' => 'peer_review',
            'model_version' => MlPrediction::RF2_EARLY_MODEL_VERSION,
            'input_features' => ['subject_area' => 'Biology', 'page_count' => 10],
            'predicted_days' => 8.5,
            'predicted_at' => now()->subDays(2),
        ]);
    }

    private function assignReviewersPayload(User $reviewer): array
    {
        return [
            'reviewer_ids' => [$reviewer->id],
            'review_type' => 'Double Blind Review',
            'response_due_date' => now()->addDays(5)->toDateString(),
            'review_due_date' => now()->addDays(20)->toDateString(),
            'message' => 'Please review this manuscript.',
        ];
    }

    public function test_first_reviewer_assignment_overwrites_the_row_in_place_and_snapshots_the_early_estimate(): void
    {
        Http::fake([
            '*/predict-peer-review-recalc' => Http::response([
                'predicted_duration_days' => 11.25,
                'model_version' => MlPrediction::RF2_RECALC_MODEL_VERSION,
            ], 200),
        ]);

        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');
        $editor = $this->makeUser('Miguel', 'Santos', 'editor@manusight.test', 'editor');
        $reviewer = $this->makeUser('Rosa', 'Reyes', 'reviewer@manusight.test', 'reviewer');

        $manuscript = $this->makeManuscript($author, $journal);
        $prediction = $this->makeEarlyPrediction($manuscript);

        $this->actingAs($editor)
            ->post(route('editor.manuscripts.assign-reviewers', $manuscript), $this->assignReviewersPayload($reviewer))
            ->assertSessionHasNoErrors();

        // Still exactly one row for this manuscript+stage — recalculation
        // must never add a second row.
        $this->assertEquals(
            1,
            MlPrediction::where('manuscript_id', $manuscript->id)->where('stage', 'peer_review')->count()
        );

        $prediction->refresh();

        $this->assertEquals('11.25', $prediction->predicted_days);
        $this->assertEquals(MlPrediction::RF2_RECALC_MODEL_VERSION, $prediction->model_version);
        $this->assertNotNull($prediction->predicted_at);

        $early = $prediction->input_features['early_prediction'] ?? null;
        $this->assertNotNull($early, 'The pre-recalculation estimate must be preserved for auditability.');
        $this->assertEquals(8.5, (float) $early['predicted_days']);
        $this->assertEquals(MlPrediction::RF2_EARLY_MODEL_VERSION, $early['model_version']);

        $this->assertArrayHasKey('current_prediction_inputs', $prediction->input_features);
        $this->assertEquals(1, $prediction->input_features['current_prediction_inputs']['reviewer_count']);

        // Original submission-level features must survive the merge.
        $this->assertEquals('Biology', $prediction->input_features['subject_area']);
        $this->assertEquals(10, $prediction->input_features['page_count']);
    }

    public function test_recalculation_fires_only_once_not_on_a_second_invitation(): void
    {
        Http::fake([
            '*/predict-peer-review-recalc' => Http::response([
                'predicted_duration_days' => 11.25,
                'model_version' => MlPrediction::RF2_RECALC_MODEL_VERSION,
            ], 200),
        ]);

        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');
        $editor = $this->makeUser('Miguel', 'Santos', 'editor@manusight.test', 'editor');
        $firstReviewer = $this->makeUser('Rosa', 'Reyes', 'reviewer1@manusight.test', 'reviewer');
        $secondReviewer = $this->makeUser('Paolo', 'Bautista', 'reviewer2@manusight.test', 'reviewer');

        $manuscript = $this->makeManuscript($author, $journal);
        $prediction = $this->makeEarlyPrediction($manuscript);

        $this->actingAs($editor)
            ->post(route('editor.manuscripts.assign-reviewers', $manuscript), $this->assignReviewersPayload($firstReviewer))
            ->assertSessionHasNoErrors();

        // Second invitation — e.g. adding a second reviewer, or re-inviting
        // after a decline. Shares the exact same guard as
        // reviewer_assigned_at, which ReviewerAssignmentGapTest already
        // confirms doesn't re-stamp on this call.
        $this->actingAs($editor)
            ->post(route('editor.manuscripts.assign-reviewers', $manuscript), $this->assignReviewersPayload($secondReviewer))
            ->assertSessionHasNoErrors();

        Http::assertSentCount(1);

        $this->assertEquals(
            1,
            MlPrediction::where('manuscript_id', $manuscript->id)->where('stage', 'peer_review')->count()
        );
    }

    public function test_failed_recalc_call_leaves_the_row_and_the_snapshot_untouched(): void
    {
        Http::fake([
            '*/predict-peer-review-recalc' => Http::response(['error' => 'internal error'], 500),
        ]);

        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');
        $editor = $this->makeUser('Miguel', 'Santos', 'editor@manusight.test', 'editor');
        $reviewer = $this->makeUser('Rosa', 'Reyes', 'reviewer@manusight.test', 'reviewer');

        $manuscript = $this->makeManuscript($author, $journal);
        $prediction = $this->makeEarlyPrediction($manuscript);

        $this->actingAs($editor)
            ->post(route('editor.manuscripts.assign-reviewers', $manuscript), $this->assignReviewersPayload($reviewer))
            ->assertSessionHasNoErrors();

        $prediction->refresh();

        $this->assertEquals('8.50', $prediction->predicted_days);
        $this->assertEquals(MlPrediction::RF2_EARLY_MODEL_VERSION, $prediction->model_version);
        $this->assertArrayNotHasKey(
            'early_prediction',
            $prediction->input_features,
            'A failed ML call must leave the row completely untouched — including not writing a snapshot.'
        );
    }

    public function test_recalculation_does_not_fire_when_initial_assessment_is_not_yet_completed(): void
    {
        Http::fake([
            '*/predict-peer-review-recalc' => Http::response([
                'predicted_duration_days' => 11.25,
                'model_version' => MlPrediction::RF2_RECALC_MODEL_VERSION,
            ], 200),
        ]);

        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');
        $editor = $this->makeUser('Miguel', 'Santos', 'editor@manusight.test', 'editor');
        $reviewer = $this->makeUser('Rosa', 'Reyes', 'reviewer@manusight.test', 'reviewer');

        // initial_assessment_completed_at intentionally left null — same
        // guard reviewer_assigned_at uses, so this must also skip the
        // recalculation.
        $manuscript = Manuscript::create([
            'user_id' => $author->id,
            'journal_id' => $journal->id,
            'reference_no' => 'JOB-' . uniqid(),
            'title' => 'A Study on Something Biological',
            'abstract' => 'Test abstract.',
            'subject_area_id' => $this->subjectArea->id,
            'page_count' => 10,
            'stage' => 'peer_review',
        ]);
        $prediction = $this->makeEarlyPrediction($manuscript);

        $this->actingAs($editor)
            ->post(route('editor.manuscripts.assign-reviewers', $manuscript), $this->assignReviewersPayload($reviewer))
            ->assertSessionHasNoErrors();

        Http::assertNothingSent();

        $prediction->refresh();
        $this->assertEquals('8.50', $prediction->predicted_days);
        $this->assertEquals(MlPrediction::RF2_EARLY_MODEL_VERSION, $prediction->model_version);
    }
}
