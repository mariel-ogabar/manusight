<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\SubjectArea;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Exercises EditorController::assignReviewers() to lock in "Time to
 * Reviewer Assignment" behavior: reviewer_assigned_at should be stamped
 * once, on the first reviewer invitation, and never overwritten by later
 * invitations (round 2, re-inviting after a decline, etc.). This is the
 * counterpart to EicAssessInitialMlPredictionTest — together they cover
 * both ends of the "editor_reviewer_coordination_days" gap.
 */
class ReviewerAssignmentGapTest extends TestCase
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

    public function test_first_assignment_stamps_reviewer_assigned_at_and_computes_coordination_days(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');
        $editor = $this->makeUser('Miguel', 'Santos', 'editor@manusight.test', 'editor');
        $reviewer = $this->makeUser('Rosa', 'Reyes', 'reviewer@manusight.test', 'reviewer');

        $assessedAt = now()->subDays(3);
        $manuscript = $this->makeManuscript($author, $journal);
        DB::table('manuscripts')->where('id', $manuscript->id)->update([
            'initial_assessment_completed_at' => $assessedAt,
        ]);
        $manuscript->refresh();

        $this->assertNull(
            $manuscript->editor_reviewer_coordination_days,
            'Accessor should return null before reviewer_assigned_at is set.'
        );

        $this->actingAs($editor)
            ->post(route('editor.manuscripts.assign-reviewers', $manuscript), $this->assignReviewersPayload($reviewer))
            ->assertSessionHasNoErrors();

        $manuscript->refresh();

        $this->assertNotNull($manuscript->reviewer_assigned_at);
        $this->assertEqualsWithDelta(3.0, (float) $manuscript->editor_reviewer_coordination_days, 0.1);
    }

    public function test_second_invitation_does_not_overwrite_reviewer_assigned_at(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');
        $editor = $this->makeUser('Miguel', 'Santos', 'editor@manusight.test', 'editor');
        $firstReviewer = $this->makeUser('Rosa', 'Reyes', 'reviewer1@manusight.test', 'reviewer');
        $secondReviewer = $this->makeUser('Paolo', 'Bautista', 'reviewer2@manusight.test', 'reviewer');

        $manuscript = $this->makeManuscript($author, $journal);
        DB::table('manuscripts')->where('id', $manuscript->id)->update([
            'initial_assessment_completed_at' => now()->subDays(3),
        ]);
        $manuscript->refresh();

        $this->actingAs($editor)
            ->post(route('editor.manuscripts.assign-reviewers', $manuscript), $this->assignReviewersPayload($firstReviewer))
            ->assertSessionHasNoErrors();

        $manuscript->refresh();
        $firstStamp = $manuscript->reviewer_assigned_at;
        $this->assertNotNull($firstStamp);

        // Simulate a second invitation happening later — e.g. adding a
        // second reviewer, or re-inviting after a decline.
        $this->travel(2)->days();

        $this->actingAs($editor)
            ->post(route('editor.manuscripts.assign-reviewers', $manuscript), $this->assignReviewersPayload($secondReviewer))
            ->assertSessionHasNoErrors();

        $manuscript->refresh();

        $this->assertTrue(
            $firstStamp->equalTo($manuscript->reviewer_assigned_at),
            'reviewer_assigned_at should only be set on the FIRST assignment, never overwritten by later invitations.'
        );
    }

    public function test_assignment_before_initial_assessment_completed_does_not_stamp_reviewer_assigned_at(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');
        $editor = $this->makeUser('Miguel', 'Santos', 'editor@manusight.test', 'editor');
        $reviewer = $this->makeUser('Rosa', 'Reyes', 'reviewer@manusight.test', 'reviewer');

        // initial_assessment_completed_at intentionally left null.
        $manuscript = $this->makeManuscript($author, $journal);

        $this->actingAs($editor)
            ->post(route('editor.manuscripts.assign-reviewers', $manuscript), $this->assignReviewersPayload($reviewer))
            ->assertSessionHasNoErrors();

        $manuscript->refresh();

        $this->assertNull(
            $manuscript->reviewer_assigned_at,
            'Should not stamp reviewer_assigned_at when initial_assessment_completed_at is null — the guard in assignReviewers() requires both.'
        );
    }
}