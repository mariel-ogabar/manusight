<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\SubjectArea;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Replaces the manual tinker_test_ml_predictions_v2.php script for the
 * RF-1 (Initial Assessment) prediction row. Covers:
 *
 *   1. A prediction row can be created for a manuscript sitting at
 *      initial_assessment, with the input_features snapshot round-tripping
 *      through the JSON cast correctly.
 *   2. model_version has no schema-level default (by design — see the
 *      create_ml_predictions_table migration), so omitting it must fail
 *      loudly rather than silently insert a blank/garbage value. This is
 *      the exact SQLSTATE[HY000] 1364 error hit in tinker; it's pinned
 *      here so it's a documented constraint, not a surprise.
 *   3. predicted_days / actual_days can be filled in later (closing the
 *      loop once the stage actually ends), independent of creation.
 */
class MlPredictionTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;
    private User $eic;
    private SubjectArea $subjectArea;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $this->subjectArea = SubjectArea::create(['name' => 'Artificial Intelligence']);

        $this->journal = Journal::create([
            'title' => 'Journal of Education',
            'abbreviation' => 'JOE-TEST',
            'acronym' => 'JOE',
            'description' => 'Test journal.',
            'ref_prefix' => 'JOE',
            'ref_year' => (string) now()->year,
            'ref_digits' => 4,
            'eic_id' => $this->eic->id,
            'is_active' => true,
        ]);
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

    private function makeManuscriptAtInitialAssessment(): Manuscript
    {
        $author = $this->makeUser('Andres', 'Cruz', 'author-' . uniqid() . '@manusight.test', 'author');

        return Manuscript::create([
            'user_id' => $author->id,
            'journal_id' => $this->journal->id,
            'reference_no' => 'JOE-' . uniqid(),
            'title' => 'A Study on Reviewer Recommendation Systems',
            'abstract' => 'Test abstract.',
            'subject_area_id' => $this->subjectArea->id,
            'page_count' => 12,
            'stage' => 'initial_assessment',
        ]);
    }

    public function test_prediction_row_can_be_created_for_manuscript_at_initial_assessment(): void
    {
        $manuscript = $this->makeManuscriptAtInitialAssessment();

        $prediction = MlPrediction::create([
            'manuscript_id' => $manuscript->id,
            'stage' => 'initial_assessment',
            'model_version' => 'rf1_v1',
            'input_features' => [
                'subject_area' => 'Artificial Intelligence',
                'eic_workload' => 2,
                'avg_eic_duration' => null,
            ],
        ]);

        $prediction->refresh();

        $this->assertEquals($manuscript->id, $prediction->manuscript_id);
        $this->assertEquals('initial_assessment', $prediction->stage);
        $this->assertEquals('rf1_v1', $prediction->model_version);
        $this->assertIsArray($prediction->input_features);
        $this->assertEquals('Artificial Intelligence', $prediction->input_features['subject_area']);
        $this->assertEquals(2, $prediction->input_features['eic_workload']);
        $this->assertNull($prediction->input_features['avg_eic_duration']);
        $this->assertNull($prediction->predicted_days);
        $this->assertNull($prediction->actual_days);

        $this->assertTrue($manuscript->is($prediction->manuscript));
    }

    public function test_creating_prediction_without_model_version_fails(): void
    {
        // Pins the exact bug hit in tinker: model_version has no column
        // default and isn't nullable, so an insert that omits it must
        // throw rather than silently succeed with an empty string.
        $manuscript = $this->makeManuscriptAtInitialAssessment();

        $this->expectException(QueryException::class);

        MlPrediction::create([
            'manuscript_id' => $manuscript->id,
            'stage' => 'initial_assessment',
            'input_features' => ['subject_area' => 'Artificial Intelligence'],
        ]);
    }

    public function test_predicted_and_actual_days_can_be_filled_in_after_creation(): void
    {
        $manuscript = $this->makeManuscriptAtInitialAssessment();

        $prediction = MlPrediction::create([
            'manuscript_id' => $manuscript->id,
            'stage' => 'initial_assessment',
            'model_version' => 'rf1_v1',
            'input_features' => ['subject_area' => 'Artificial Intelligence'],
        ]);

        $prediction->update([
            'predicted_days' => 3.75,
            'predicted_at' => now(),
        ]);

        $prediction->refresh();
        $this->assertEquals('3.75', $prediction->predicted_days);

        // Ground truth arrives later, once the stage actually ends.
        $prediction->update(['actual_days' => 4.00]);
        $prediction->refresh();
        $this->assertEquals('4.00', $prediction->actual_days);
    }
}