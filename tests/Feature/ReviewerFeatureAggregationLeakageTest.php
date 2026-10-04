<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\SubjectArea;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Locks in the manuscript-level RF-2 recalculation contract for the
 * multi-reviewer case: exactly one aggregated feature vector per
 * manuscript (never one prediction per reviewer), with the aggregation
 * formulas from ReviewerFeatureService/EditorController::assignReviewers(),
 * and — critically — without leaking the current assignment into its own
 * feature vector.
 *
 * Companion to PeerReviewRecalcTriggerTest (single reviewer, replacement/
 * snapshot behavior) and ReviewerAssignmentGapTest (reviewer_assigned_at
 * timing). This file specifically covers Section 2/9 of the RF-2 backend
 * alignment spec: reviewer_workload and reviewer_response_rate must
 * reflect each reviewer's PRE-EXISTING state, not include the
 * manuscript_reviewer rows just inserted for the manuscript being
 * assigned.
 */
class ReviewerFeatureAggregationLeakageTest extends TestCase
{
    use RefreshDatabase;

    private SubjectArea $subjectArea;
    private SubjectArea $otherSubjectArea;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->subjectArea = SubjectArea::create(['name' => 'Biology']);
        $this->otherSubjectArea = SubjectArea::create(['name' => 'Chemistry']);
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

    private function makeManuscript(User $author, Journal $journal, SubjectArea $subjectArea, string $stage = 'peer_review'): Manuscript
    {
        return Manuscript::create([
            'user_id' => $author->id,
            'journal_id' => $journal->id,
            'reference_no' => 'JOB-' . uniqid(),
            'title' => 'A Study on Something ' . uniqid(),
            'abstract' => 'Test abstract.',
            'subject_area_id' => $subjectArea->id,
            'page_count' => 10,
            'stage' => $stage,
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

    public function test_multi_reviewer_assignment_produces_exactly_one_correctly_aggregated_prediction_row(): void
    {
        Http::fake([
            '*/predict-peer-review-recalc' => Http::response([
                'predicted_duration_days' => 12.0,
                'model_version' => MlPrediction::RF2_RECALC_MODEL_VERSION,
            ], 200),
        ]);

        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');
        $editor = $this->makeUser('Miguel', 'Santos', 'editor@manusight.test', 'editor');

        $reviewerA = $this->makeUser('Rosa', 'Reyes', 'reviewerA@manusight.test', 'reviewer');
        $reviewerB = $this->makeUser('Paolo', 'Bautista', 'reviewerB@manusight.test', 'reviewer');
        $reviewerC = $this->makeUser('Liza', 'Domingo', 'reviewerC@manusight.test', 'reviewer');

        // Reviewer A: one PRE-EXISTING in-progress assignment on a
        // different manuscript (workload = 1 before the new assignment),
        // plus one completed historical review (5-day turnaround, fully
        // responded) elsewhere. Subject-area match: yes.
        $otherManuscript1 = $this->makeManuscript($author, $journal, $this->otherSubjectArea, 'peer_review');
        DB::table('manuscript_reviewer')->insert([
            'manuscript_id' => $otherManuscript1->id,
            'reviewer_id' => $reviewerA->id,
            'round' => 1,
            'status' => 'in_progress',
            'review_type' => 'Double Blind Review',
            'date_invited' => now()->subDays(20),
        ]);

        $otherManuscript2 = $this->makeManuscript($author, $journal, $this->otherSubjectArea, 'peer_review');
        DB::table('manuscript_reviewer')->insert([
            'manuscript_id' => $otherManuscript2->id,
            'reviewer_id' => $reviewerA->id,
            'round' => 1,
            'status' => 'completed',
            'review_type' => 'Double Blind Review',
            'date_invited' => now()->subDays(15),
            'completed_at' => now()->subDays(10), // 5-day historical duration
        ]);

        DB::table('reviewer_subject_area')->insert([
            'user_id' => $reviewerA->id,
            'subject_area_id' => $this->subjectArea->id,
        ]);

        // Reviewer B: no history at all — workload 0, avg_duration null,
        // response_rate null (0 non-cancelled invitations). No subject match.
        // (No rows inserted for reviewerB.)

        // Reviewer C: no history either, but DOES have a subject match.
        DB::table('reviewer_subject_area')->insert([
            'user_id' => $reviewerC->id,
            'subject_area_id' => $this->subjectArea->id,
        ]);

        $manuscript = $this->makeManuscript($author, $journal, $this->subjectArea, 'peer_review');
        $prediction = $this->makeEarlyPrediction($manuscript);

        $this->actingAs($editor)
            ->post(route('editor.manuscripts.assign-reviewers', $manuscript), [
                'reviewer_ids' => [$reviewerA->id, $reviewerB->id, $reviewerC->id],
                'review_type' => 'Double Blind Review',
                'response_due_date' => now()->addDays(5)->toDateString(),
                'review_due_date' => now()->addDays(20)->toDateString(),
                'message' => 'Please review this manuscript.',
            ])
            ->assertSessionHasNoErrors();

        // Exactly one manuscript-level prediction row — never one per
        // reviewer, regardless of how many reviewers were assigned.
        $this->assertEquals(
            1,
            MlPrediction::where('manuscript_id', $manuscript->id)->where('stage', 'peer_review')->count()
        );

        Http::assertSentCount(1);

        $sentPayload = null;
        Http::assertSent(function ($request) use (&$sentPayload) {
            if (str_contains($request->url(), '/predict-peer-review-recalc')) {
                $sentPayload = $request->data();
                return true;
            }
            return false;
        });

        $this->assertIsArray($sentPayload, 'The recalc request should have been captured by the closure above.');

        // reviewer_count: 3 reviewers assigned.
        $this->assertEquals(3, $sentPayload['reviewer_count']);

        // reviewer_workload: mean(1, 0, 0) = 0.33 — PRE-EXISTING workload
        // only. If the current assignment's own just-inserted 'invited'
        // rows leaked in, this would instead be mean(2, 1, 1) = 1.33.
        $this->assertEqualsWithDelta(0.33, (float) $sentPayload['reviewer_workload'], 0.01);

        // reviewer_avg_duration: only reviewer A has a non-null value (5.0);
        // B and C are excluded from the denominator, not treated as 0.
        $this->assertEqualsWithDelta(5.0, (float) $sentPayload['reviewer_avg_duration'], 0.1);

        // reviewer_response_rate: only reviewer A has a non-null value.
        // A's pre-existing non-cancelled invitations are the in_progress
        // row (responded) and the completed row (responded) = 2/2 = 1.0.
        // If the newly-inserted 'invited' row for THIS manuscript leaked
        // into the denominator, this would instead be 2/3 = 0.67.
        $this->assertEqualsWithDelta(1.0, (float) $sentPayload['reviewer_response_rate'], 0.01);

        // reviewer_subject_match_ratio: A and C match, B does not = 2/3.
        $this->assertEqualsWithDelta(0.67, (float) $sentPayload['reviewer_subject_match_ratio'], 0.01);

        // The payload must not carry per-reviewer records — only the
        // aggregated manuscript-level feature vector.
        $this->assertArrayNotHasKey('reviewer_ids', $sentPayload);
        $this->assertArrayNotHasKey('reviewers', $sentPayload);

        $prediction->refresh();
        $this->assertEquals('12.00', $prediction->predicted_days);
        $this->assertEquals(MlPrediction::RF2_RECALC_MODEL_VERSION, $prediction->model_version);
    }

    public function test_reviewer_workload_excludes_the_manuscript_currently_being_assigned(): void
    {
        Http::fake([
            '*/predict-peer-review-recalc' => Http::response([
                'predicted_duration_days' => 10.0,
                'model_version' => MlPrediction::RF2_RECALC_MODEL_VERSION,
            ], 200),
        ]);

        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');
        $editor = $this->makeUser('Miguel', 'Santos', 'editor@manusight.test', 'editor');
        $reviewer = $this->makeUser('Rosa', 'Reyes', 'reviewer@manusight.test', 'reviewer');

        // Reviewer has NO pre-existing workload anywhere.
        $manuscript = $this->makeManuscript($author, $journal, $this->subjectArea, 'peer_review');
        $prediction = $this->makeEarlyPrediction($manuscript);

        $this->actingAs($editor)
            ->post(route('editor.manuscripts.assign-reviewers', $manuscript), [
                'reviewer_ids' => [$reviewer->id],
                'review_type' => 'Double Blind Review',
                'response_due_date' => now()->addDays(5)->toDateString(),
                'review_due_date' => now()->addDays(20)->toDateString(),
                'message' => 'Please review this manuscript.',
            ])
            ->assertSessionHasNoErrors();

        $sentPayload = null;
        Http::assertSent(function ($request) use (&$sentPayload) {
            if (str_contains($request->url(), '/predict-peer-review-recalc')) {
                $sentPayload = $request->data();
                return true;
            }
            return false;
        });

        $this->assertIsArray($sentPayload, 'The recalc request should have been captured by the closure above.');

        // The manuscript_reviewer row for THIS manuscript (status
        // 'invited') now exists in the database — but reviewer_workload
        // must still read 0, not 1, since it must reflect the reviewer's
        // state BEFORE this assignment.
        $this->assertEquals(
            1,
            DB::table('manuscript_reviewer')
                ->where('manuscript_id', $manuscript->id)
                ->where('reviewer_id', $reviewer->id)
                ->where('status', 'invited')
                ->count(),
            'Sanity check: the new invited row should exist in the database.'
        );

        $this->assertEqualsWithDelta(
            0.0,
            (float) $sentPayload['reviewer_workload'],
            0.01,
            'reviewer_workload must not count the manuscript_reviewer row just created for the manuscript being assigned.'
        );
    }
}