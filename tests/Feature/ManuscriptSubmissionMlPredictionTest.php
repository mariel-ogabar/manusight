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
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Exercises the real manuscripts.store() endpoint (not a direct model
 * write) to lock in the RF-1 placeholder MlPrediction row it creates.
 * This is the flow that was actually throwing SQLSTATE[HY000] 1364
 * (missing model_version) in production before the fix in
 * MlPrediction::RF1_MODEL_VERSION — MlPredictionTest only covered the
 * model/DB constraint in isolation, not this controller wiring.
 */
class ManuscriptSubmissionMlPredictionTest extends TestCase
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

        // Deterministically fail every ML-service call (RF1's /predict and
        // the four Early endpoints, plus Step A10's /models/status that
        // MlPredictionService now checks first) instead of relying on
        // nothing being reachable at 127.0.0.1:8001 — that stopped being
        // true once the real FastAPI service started running locally
        // during A10/B5 development, which silently turned this into a
        // live integration test.
        Http::fake([
            rtrim(config('services.ml_service.url'), '/') . '/*' => Http::response(['status' => 'error'], 503),
        ]);

        $this->actingAs($author)->post(route('manuscripts.store'), [
            'journal_id' => $journal->id,
            'title' => $title,
            'abstract' => 'Test abstract.',
            'ai_declaration' => 'No AI tools were used.',
            'subject_area_id' => $this->subjectArea->id,
            'page_count' => 10,
            'keywords' => ['testing'],
            'manuscript_file' => UploadedFile::fake()->create('manuscript.pdf', 300, 'application/pdf'),
        ])->assertSessionHas('success');
    }

    public function test_submitting_to_a_journal_with_an_eic_creates_a_placeholder_prediction_row(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $this->submit($author, $journal, 'A Study on Reviewer Recommendation Systems');

        $manuscript = Manuscript::where('title', 'A Study on Reviewer Recommendation Systems')->firstOrFail();
        $prediction = MlPrediction::where('manuscript_id', $manuscript->id)->first();

        $this->assertNotNull($prediction, 'Submitting to an EIC-assigned journal should create a placeholder MlPrediction row.');
        $this->assertEquals('initial_assessment', $prediction->stage);
        $this->assertEquals(MlPrediction::RF1_MODEL_VERSION, $prediction->model_version);
        $this->assertEquals('Artificial Intelligence', $prediction->input_features['subject_area']);
        $this->assertNull($prediction->input_features['avg_eic_duration']);
        $this->assertNull($prediction->predicted_days, 'predicted_days stays null until the FastAPI service is wired up.');
        $this->assertNull($prediction->predicted_at);
    }

    public function test_eic_workload_counts_other_open_manuscripts_under_the_same_eic(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        // Two manuscripts already sitting at initial_assessment under this EIC.
        Manuscript::create([
            'user_id' => $author->id,
            'journal_id' => $journal->id,
            'reference_no' => 'JOE-EXISTING-1',
            'title' => 'Existing Manuscript 1',
            'abstract' => 'Test.',
            'subject_area_id' => $this->subjectArea->id,
            'page_count' => 5,
            'stage' => 'initial_assessment',
        ]);
        Manuscript::create([
            'user_id' => $author->id,
            'journal_id' => $journal->id,
            'reference_no' => 'JOE-EXISTING-2',
            'title' => 'Existing Manuscript 2',
            'abstract' => 'Test.',
            'subject_area_id' => $this->subjectArea->id,
            'page_count' => 5,
            'stage' => 'initial_assessment',
        ]);

        $this->submit($author, $journal, 'The New Submission');

        $manuscript = Manuscript::where('title', 'The New Submission')->firstOrFail();
        $prediction = MlPrediction::where('manuscript_id', $manuscript->id)->first();

        // 2 pre-existing + the new submission itself (already persisted with
        // stage=initial_assessment by the time the count runs).
        $this->assertEquals(3, $prediction->input_features['eic_workload']);
    }

    public function test_submitting_to_a_journal_without_an_eic_does_not_create_a_prediction_row(): void
    {
        $journal = $this->makeJournal(null);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $this->submit($author, $journal, 'Unassigned Journal Submission');

        $manuscript = Manuscript::where('title', 'Unassigned Journal Submission')->firstOrFail();

        // RF1 (initial_assessment) is gated on $journal->eic_id and must be
        // skipped here. RF2/3/4/5 Early are deliberately NOT eic-gated (see
        // ManuscriptController::store()) and are still created regardless —
        // this assertion only covers RF1's own gate, not "zero ML rows".
        $this->assertEquals(
            0,
            MlPrediction::where('manuscript_id', $manuscript->id)->where('stage', 'initial_assessment')->count()
        );
    }
}