<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\SubjectArea;
use App\Models\User;
use App\Services\MlPredictionService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Covers MlPredictionService in isolation via Http::fake() — no live
 * FastAPI process needed. Complements ManuscriptSubmissionMlPredictionTest,
 * which covers the placeholder row's creation but predates the ML call
 * itself being wired in.
 */
class MlPredictionServiceTest extends TestCase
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

    private function makePendingPrediction(): MlPrediction
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = Journal::create([
            'title' => 'Journal of Education',
            'abbreviation' => 'JOE-' . uniqid(),
            'acronym' => 'JOE',
            'description' => 'Test journal.',
            'ref_prefix' => 'JOE',
            'ref_year' => (string) now()->year,
            'ref_digits' => 4,
            'eic_id' => $eic->id,
            'is_active' => true,
        ]);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $manuscript = Manuscript::create([
            'user_id' => $author->id,
            'journal_id' => $journal->id,
            'reference_no' => 'JOE-' . uniqid(),
            'title' => 'Test Manuscript',
            'abstract' => 'Test abstract.',
            'subject_area_id' => $this->subjectArea->id,
            'page_count' => 10,
            'stage' => 'initial_assessment',
        ]);

        return MlPrediction::create([
            'manuscript_id' => $manuscript->id,
            'stage' => 'initial_assessment',
            'model_version' => MlPrediction::RF1_MODEL_VERSION,
            'input_features' => [
                'subject_area' => 'Artificial Intelligence',
                'eic_workload' => 1,
                'avg_eic_duration' => null,
            ],
        ]);
    }

    public function test_successful_predict_call_fills_in_predicted_days(): void
    {
        Http::fake([
            '*/predict' => Http::response([
                'predicted_duration_days' => 4.99,
                'model_version' => 'rf1_v2',
                'used_avg_eic_duration_fallback' => true,
            ], 200),
        ]);

        $prediction = $this->makePendingPrediction();

        app(MlPredictionService::class)->predictInitialAssessment($prediction);

        $prediction->refresh();
        $this->assertEquals('4.99', $prediction->predicted_days);
        $this->assertEquals('rf1_v2', $prediction->model_version);
        $this->assertNotNull($prediction->predicted_at);
    }

    public function test_failed_predict_call_leaves_row_untouched(): void
    {
        Http::fake([
            '*/predict' => Http::response(['error' => 'internal error'], 500),
        ]);

        $prediction = $this->makePendingPrediction();

        app(MlPredictionService::class)->predictInitialAssessment($prediction);

        $prediction->refresh();
        $this->assertNull($prediction->predicted_days);
        $this->assertNull($prediction->predicted_at);
    }

    public function test_unreachable_service_leaves_row_untouched(): void
    {
        Http::fake(function () {
            throw new \Illuminate\Http\Client\ConnectionException('Connection refused');
        });

        $prediction = $this->makePendingPrediction();

        app(MlPredictionService::class)->predictInitialAssessment($prediction);

        $prediction->refresh();
        $this->assertNull($prediction->predicted_days);
        $this->assertNull($prediction->predicted_at);
    }
}