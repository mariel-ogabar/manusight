<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\ManuscriptFile;
use App\Models\MlPrediction;
use App\Models\SubjectArea;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Exercises the two ends of RF-2's manuscript-level duration clock:
 *
 *  - EicDashboardController::assignEditor() stamping peer_review_started_at
 *    once, at the actual start of peer-review handling, guarded against
 *    being reset by a later re-assignment.
 *  - EicDashboardController::submitFinalDecision() closing it out on ALL
 *    FOUR decision outcomes (accept, minor_revision, major_revision,
 *    reject) and backfilling both manuscripts.actual_peer_review_days and
 *    the stage='peer_review' ml_predictions row's actual_days.
 *
 * Companion to ReviewerAssignmentGapTest (reviewer_assigned_at /
 * editor_reviewer_coordination_days — a related but distinct metric) and
 * EicAssessInitialMlPredictionTest (the RF-1 equivalent of the "closing
 * the loop" half of this test).
 */
class PeerReviewDurationTimestampsTest extends TestCase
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

    /**
     * assignEditor() validates editor_id against the journal's roster
     * (Journal::editorRoster()), so a plain 'editor' role holder isn't
     * enough — they must be on journal_staff too.
     */
    private function addToEditorRoster(Journal $journal, User $editor): void
    {
        DB::table('journal_staff')->insert([
            'journal_id' => $journal->id,
            'user_id' => $editor->id,
            'role' => 'editor',
            'invited_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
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
            'stage' => 'peer_review',
        ], $overrides));
    }

    private function submitDecision(User $eic, Manuscript $manuscript, string $decision, array $extra = [])
    {
        return $this->actingAs($eic)
            ->post(route('eic.manuscripts.final-decision', $manuscript), array_merge([
                'decision' => $decision,
            ], $extra));
    }

    // ---------------------------------------------------------------
    // peer_review_started_at — set at Editor Assignment
    // ---------------------------------------------------------------

    public function test_first_editor_assignment_stamps_peer_review_started_at(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');
        $editor = $this->makeUser('Miguel', 'Santos', 'editor@manusight.test', 'editor');
        $this->addToEditorRoster($journal, $editor);

        $manuscript = $this->makeManuscript($author, $journal);
        $this->assertNull($manuscript->peer_review_started_at);

        $this->actingAs($eic)
            ->post(route('eic.manuscripts.assign-editor', $manuscript), ['editor_id' => $editor->id])
            ->assertSessionHas('success');

        $manuscript->refresh();

        $this->assertNotNull($manuscript->peer_review_started_at);
        $this->assertEquals($editor->id, $manuscript->assigned_editor_id);
    }

    public function test_reassigning_editor_does_not_reset_peer_review_started_at(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');
        $firstEditor = $this->makeUser('Miguel', 'Santos', 'editor1@manusight.test', 'editor');
        $secondEditor = $this->makeUser('Carla', 'Mendoza', 'editor2@manusight.test', 'editor');
        $this->addToEditorRoster($journal, $firstEditor);
        $this->addToEditorRoster($journal, $secondEditor);

        $manuscript = $this->makeManuscript($author, $journal);

        $this->actingAs($eic)
            ->post(route('eic.manuscripts.assign-editor', $manuscript), ['editor_id' => $firstEditor->id])
            ->assertSessionHas('success');

        $manuscript->refresh();
        $firstStamp = $manuscript->peer_review_started_at;
        $this->assertNotNull($firstStamp);

        // Simulate a later re-assignment (e.g. the first editor recuses) —
        // the clock must not restart.
        $this->travel(4)->days();

        $this->actingAs($eic)
            ->post(route('eic.manuscripts.assign-editor', $manuscript), ['editor_id' => $secondEditor->id])
            ->assertSessionHas('success');

        $manuscript->refresh();

        $this->assertEquals($secondEditor->id, $manuscript->assigned_editor_id);
        $this->assertTrue(
            $firstStamp->equalTo($manuscript->peer_review_started_at),
            'peer_review_started_at should only be set on the first editor assignment, never reset on re-assignment.'
        );
    }

    // ---------------------------------------------------------------
    // peer_review_completed_at / actual_peer_review_days — set on the
    // final editorial decision, on all four outcomes
    // ---------------------------------------------------------------

    public function test_reject_decision_closes_out_peer_review_duration(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $manuscript = $this->makeManuscript($author, $journal, [
            'peer_review_started_at' => now()->subDays(6),
        ]);

        $prediction = MlPrediction::create([
            'manuscript_id' => $manuscript->id,
            'stage' => 'peer_review',
            'model_version' => MlPrediction::RF2_EARLY_MODEL_VERSION,
            'input_features' => ['subject_area' => 'Biology', 'page_count' => 10],
        ]);

        $this->submitDecision($eic, $manuscript, 'reject')->assertSessionHasNoErrors();

        $manuscript->refresh();
        $prediction->refresh();

        $this->assertEquals('final_editorial_decision', $manuscript->stage);
        $this->assertNotNull($manuscript->peer_review_completed_at);
        $this->assertEqualsWithDelta(6.0, (float) $manuscript->actual_peer_review_days, 0.1);
        $this->assertEqualsWithDelta(6.0, (float) $prediction->actual_days, 0.1);
    }

    public function test_minor_revision_decision_closes_out_peer_review_duration(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $manuscript = $this->makeManuscript($author, $journal, [
            'peer_review_started_at' => now()->subDays(4),
        ]);

        $prediction = MlPrediction::create([
            'manuscript_id' => $manuscript->id,
            'stage' => 'peer_review',
            'model_version' => MlPrediction::RF2_EARLY_MODEL_VERSION,
            'input_features' => ['subject_area' => 'Biology', 'page_count' => 10],
        ]);

        $this->submitDecision($eic, $manuscript, 'minor_revision')->assertSessionHasNoErrors();

        $manuscript->refresh();
        $prediction->refresh();

        $this->assertEquals('revision', $manuscript->stage);
        $this->assertNotNull($manuscript->peer_review_completed_at);
        $this->assertEqualsWithDelta(4.0, (float) $manuscript->actual_peer_review_days, 0.1);
        $this->assertEqualsWithDelta(4.0, (float) $prediction->actual_days, 0.1);
    }

    public function test_major_revision_decision_closes_out_peer_review_duration(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $manuscript = $this->makeManuscript($author, $journal, [
            'peer_review_started_at' => now()->subDays(9),
        ]);

        $prediction = MlPrediction::create([
            'manuscript_id' => $manuscript->id,
            'stage' => 'peer_review',
            'model_version' => MlPrediction::RF2_EARLY_MODEL_VERSION,
            'input_features' => ['subject_area' => 'Biology', 'page_count' => 10],
        ]);

        $this->submitDecision($eic, $manuscript, 'major_revision')->assertSessionHasNoErrors();

        $manuscript->refresh();
        $prediction->refresh();

        $this->assertEquals('revision', $manuscript->stage);
        $this->assertNotNull($manuscript->peer_review_completed_at);
        $this->assertEqualsWithDelta(9.0, (float) $manuscript->actual_peer_review_days, 0.1);
        $this->assertEqualsWithDelta(9.0, (float) $prediction->actual_days, 0.1);
    }

    public function test_accept_decision_closes_out_peer_review_duration(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $manuscript = $this->makeManuscript($author, $journal, [
            'current_round' => 1,
            'peer_review_started_at' => now()->subDays(11),
        ]);

        $prediction = MlPrediction::create([
            'manuscript_id' => $manuscript->id,
            'stage' => 'peer_review',
            'model_version' => MlPrediction::RF2_EARLY_MODEL_VERSION,
            'input_features' => ['subject_area' => 'Biology', 'page_count' => 10],
        ]);

        $file = ManuscriptFile::create([
            'manuscript_id' => $manuscript->id,
            'file_path' => 'manuscripts/test/manuscript.pdf',
            'file_type' => 'manuscript',
            'round_assigned' => 1,
        ]);

        $this->submitDecision($eic, $manuscript, 'accept', [
            'selected_file_ids' => [$file->id],
        ])->assertSessionHasNoErrors();

        $manuscript->refresh();
        $prediction->refresh();

        // 'accept' still routes to twg_endorsement, not straight to
        // production — see the NOTE in submitFinalDecision() this test
        // deliberately doesn't disturb. What matters here is that RF-2's
        // clock still stops, exactly like the other three outcomes.
        $this->assertEquals('twg_endorsement', $manuscript->stage);
        $this->assertNotNull($manuscript->peer_review_completed_at);
        $this->assertEqualsWithDelta(11.0, (float) $manuscript->actual_peer_review_days, 0.1);
        $this->assertEqualsWithDelta(11.0, (float) $prediction->actual_days, 0.1);
    }

    public function test_does_not_fabricate_a_duration_when_peer_review_never_started(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        // peer_review_started_at intentionally left null (e.g. a
        // manuscript that reaches a final decision without ever going
        // through assignEditor()). The guard in submitFinalDecision()
        // must skip the RF-2 block entirely rather than crash or invent
        // a duration.
        $manuscript = $this->makeManuscript($author, $journal);

        $this->submitDecision($eic, $manuscript, 'reject')->assertSessionHasNoErrors();

        $manuscript->refresh();

        $this->assertNull($manuscript->peer_review_completed_at);
        $this->assertNull($manuscript->actual_peer_review_days);
    }
}
