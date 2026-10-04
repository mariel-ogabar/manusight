<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * RF-4 / RF-5 export filter: production and publication targets are only
 * exported for manuscripts that recorded the new start column, because older
 * rows were measured from created_at / updated_at and mean something else.
 */
class MlExportStartedAtFilterTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;
    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.ml_service.export_token' => 'test-token']);
        $this->seed(RoleSeeder::class);

        $eic = User::create([
            'first_name' => 'Elena', 'last_name' => 'Ilagan', 'email' => 'eic@manusight.test',
            'password' => Hash::make('Demo1234!'), 'email_verified_at' => now(),
        ]);
        $eic->assignRole('eic');
        $this->author = User::create([
            'first_name' => 'Andres', 'last_name' => 'Cruz', 'email' => 'author@manusight.test',
            'password' => Hash::make('Demo1234!'), 'email_verified_at' => now(),
        ]);
        $this->author->assignRole('author');

        $this->journal = Journal::create([
            'title' => 'Journal of Biology', 'abbreviation' => 'JOB-' . uniqid(), 'acronym' => 'JOB',
            'description' => 'Test journal.', 'ref_prefix' => 'JOB', 'ref_year' => (string) now()->year,
            'ref_digits' => 4, 'eic_id' => $eic->id, 'is_active' => true,
        ]);
    }

    /** A manuscript with one finished early prediction row for the stage. */
    private function withRow(string $stage, array $manuscriptOverrides = []): Manuscript
    {
        $m = Manuscript::create(array_merge([
            'user_id' => $this->author->id, 'journal_id' => $this->journal->id, 'reference_no' => 'JOB-' . uniqid(),
            'title' => 'Paper', 'abstract' => 'Test abstract.', 'page_count' => 10, 'stage' => 'publication',
        ], $manuscriptOverrides));

        MlPrediction::create([
            'manuscript_id' => $m->id, 'stage' => $stage, 'model_version' => $stage . '_early_v1',
            'predicted_days' => 5, 'actual_days' => 4.5, 'predicted_at' => now(),
            'input_features' => ['subject_area' => 'Biology', 'page_count' => 10],
        ]);

        return $m;
    }

    private function export(string $slug): array
    {
        return $this->getJson("/internal/ml-export/{$slug}", ['X-ML-Export-Token' => 'test-token'])
            ->assertOk()
            ->json();
    }

    public function test_rf4_exports_only_manuscripts_with_a_production_start(): void
    {
        $new = $this->withRow('production', ['production_started_at' => now()->subDays(6)]);
        $this->withRow('production'); // old row: measured from created_at

        $out = $this->export('rf4-early');

        $this->assertSame(1, $out['count']);
        $this->assertSame($new->id, $out['data'][0]['manuscript_id']);
    }

    public function test_rf5_exports_only_manuscripts_with_a_publication_start(): void
    {
        $new = $this->withRow('publication', ['publication_started_at' => now()->subDays(3)]);
        $this->withRow('publication'); // old row: measured from updated_at

        $out = $this->export('rf5-early');

        $this->assertSame(1, $out['count']);
        $this->assertSame($new->id, $out['data'][0]['manuscript_id']);
    }

    public function test_each_model_checks_its_own_column(): void
    {
        // Production started but publication did not: counts for RF-4 only.
        $this->withRow('production', ['production_started_at' => now()->subDays(6)]);
        $this->withRow('publication', ['production_started_at' => now()->subDays(6)]);

        $this->assertSame(1, $this->export('rf4-early')['count']);
        $this->assertSame(0, $this->export('rf5-early')['count']);
    }

    public function test_the_other_models_are_not_filtered(): void
    {
        $this->withRow('peer_review');
        $this->withRow('revision');

        $this->assertSame(1, $this->export('rf2-early')['count']);
        $this->assertSame(1, $this->export('rf3-early')['count']);
    }
}
