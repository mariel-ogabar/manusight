<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\SubjectArea;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Exercises the real manuscripts.store() endpoint to lock in the RF-2
 * "early estimate" placeholder row it creates — the fix from Section 8 of
 * the RF-2 backend-prep effort (originally miswired into assignEditor(),
 * which fires far too late; the spec requires this at submission, before
 * Initial Assessment/Agreement/Editor Assignment even happen).
 *
 * Companion to ManuscriptSubmissionMlPredictionTest, which covers the RF-1
 * placeholder created in the same request. The two rows are deliberately
 * NOT gated the same way: RF-1 requires $journal->eic_id, RF-2 does not
 * (it has no dependency on EIC workload) — see
 * test_creates_peer_review_placeholder_even_without_an_eic below, which is
 * the RF-2 mirror of
 * ManuscriptSubmissionMlPredictionTest::test_submitting_to_a_journal_without_an_eic_does_not_create_a_prediction_row().
 */
class PeerReviewEarlyPredictionPlaceholderTest extends TestCase
{
    use RefreshDatabase;

    private SubjectArea $subjectArea;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->subjectArea = SubjectArea::create(['name' => 'Artificial Intelligence']);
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

    private function makeJournal(?User $eic): Journal
    {
        return Journal::create([
            'title' => 'Journal of Education',
            'abbreviation' => 'JOE-' . uniqid(),
            'acronym' => 'JOE',
            'description' => 'Test journal.',
            'ref_prefix' => 'JOE',
            'ref_year' => (string) now()->year,
            'ref_digits' => 4,
            'eic_id' => $eic?->id,
            'is_active' => true,
        ]);
    }

    private function submit(User $author, Journal $journal, string $title): void
    {
        Storage::fake('public');

        $this->actingAs($author)->post(route('manuscripts.store'), [
            'journal_id' => $journal->id,
            'title' => $title,
            'abstract' => 'Test abstract.',
            'ai_declaration' => 'No AI tools were used.',
            'subject_area_id' => $this->subjectArea->id,
            'page_count' => 24,
            'keywords' => ['testing'],
            'manuscript_file' => UploadedFile::fake()->create('manuscript.pdf', 300, 'application/pdf'),
        ])->assertSessionHas('success');
    }

    public function test_submission_creates_peer_review_placeholder_row_with_correct_shape(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $this->submit($author, $journal, 'A Study on Peer Review Duration Estimation');

        $manuscript = Manuscript::where('title', 'A Study on Peer Review Duration Estimation')->firstOrFail();
        $prediction = MlPrediction::where('manuscript_id', $manuscript->id)
            ->where('stage', 'peer_review')
            ->first();

        $this->assertNotNull($prediction, 'Submitting a manuscript should create a placeholder peer_review MlPrediction row.');
        $this->assertEquals(MlPrediction::RF2_EARLY_MODEL_VERSION, $prediction->model_version);

        // Submission-level only — no reviewer info should ever be invented
        // for the early estimate (Section 8's explicit requirement).
        $this->assertEqualsCanonicalizing(
            ['subject_area', 'page_count'],
            array_keys($prediction->input_features)
        );
        $this->assertEquals('Artificial Intelligence', $prediction->input_features['subject_area']);
        $this->assertEquals(24, $prediction->input_features['page_count']);

        $this->assertNull($prediction->predicted_days, 'predicted_days stays null until /predict-peer-review-early is wired up.');
        $this->assertNull($prediction->predicted_at);
    }

    public function test_creates_peer_review_placeholder_even_without_an_eic(): void
    {
        // Deliberately the opposite of RF-1's behavior: the RF-1 block is
        // gated on $journal->eic_id, but RF-2's early estimate has no such
        // dependency and must still fire.
        $journal = $this->makeJournal(null);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $this->submit($author, $journal, 'Unassigned Journal Submission (RF-2)');

        $manuscript = Manuscript::where('title', 'Unassigned Journal Submission (RF-2)')->firstOrFail();

        $this->assertEquals(
            0,
            MlPrediction::where('manuscript_id', $manuscript->id)->where('stage', 'initial_assessment')->count(),
            'RF-1 is gated on eic_id — no initial_assessment row should exist.'
        );

        $this->assertEquals(
            1,
            MlPrediction::where('manuscript_id', $manuscript->id)->where('stage', 'peer_review')->count(),
            'RF-2 is NOT gated on eic_id — the peer_review placeholder should exist regardless.'
        );
    }

    public function test_only_one_peer_review_row_is_created_per_submission(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $this->submit($author, $journal, 'Single Placeholder Row Check');

        $manuscript = Manuscript::where('title', 'Single Placeholder Row Check')->firstOrFail();

        $this->assertEquals(
            1,
            MlPrediction::where('manuscript_id', $manuscript->id)->where('stage', 'peer_review')->count()
        );
    }
}
