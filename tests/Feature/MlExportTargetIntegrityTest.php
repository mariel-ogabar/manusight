<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\StageSchedule;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Training integrity: the ML export target is ml_predictions.actual_days.
 * The manual / scheduled timeline must never become the target, and no
 * schedule column may leak into the exported features.
 */
class MlExportTargetIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private Manuscript $manuscript;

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

        $author = User::create([
            'first_name' => 'Andres', 'last_name' => 'Cruz', 'email' => 'author@manusight.test',
            'password' => Hash::make('Demo1234!'), 'email_verified_at' => now(),
        ]);
        $author->assignRole('author');

        $journal = Journal::create([
            'title' => 'Journal of Biology', 'abbreviation' => 'JOB-' . uniqid(), 'acronym' => 'JOB',
            'description' => 'Test journal.', 'ref_prefix' => 'JOB', 'ref_year' => (string) now()->year,
            'ref_digits' => 4, 'eic_id' => $eic->id, 'is_active' => true,
        ]);

        $this->manuscript = Manuscript::create([
            'user_id' => $author->id, 'journal_id' => $journal->id, 'reference_no' => 'JOB-' . uniqid(),
            'title' => 'Paper', 'abstract' => 'Test abstract.', 'page_count' => 10, 'stage' => 'peer_review',
        ]);

        // Model predicted 14 days; the stage really took 11.5.
        MlPrediction::create([
            'manuscript_id' => $this->manuscript->id,
            'stage' => 'peer_review',
            'model_version' => 'peer_review_early_v1',
            'predicted_days' => 14,
            'actual_days' => 11.5,
            'predicted_at' => now(),
            'input_features' => ['subject_area' => 'Biology', 'page_count' => 10],
        ]);
    }

    private function scheduleWith(int $scheduled, ?int $manual, bool $adjusted): void
    {
        StageSchedule::updateOrCreate(
            ['manuscript_id' => $this->manuscript->id, 'stage' => 'peer_review'],
            [
                'position' => 2,
                'ml_estimated_duration' => 14,
                'manual_adjusted_duration' => $manual,
                'scheduled_duration' => $scheduled,
                'is_manually_adjusted' => $adjusted,
                'actual_duration' => 11.5,
            ]
        );
    }

    private function export(): array
    {
        return $this->getJson('/internal/ml-export/rf2-early', ['X-ML-Export-Token' => 'test-token'])
            ->assertOk()
            ->json();
    }

    public function test_the_target_is_actual_days_not_the_scheduled_duration(): void
    {
        // The EIC stretched the schedule to 30 days by hand.
        $this->scheduleWith(scheduled: 30, manual: 30, adjusted: true);

        $out = $this->export();

        $this->assertSame(1, $out['count']);
        $this->assertSame(11.5, $out['data'][0]['target']);
        $this->assertNotEquals(30.0, $out['data'][0]['target']);
    }

    public function test_changing_the_schedule_never_changes_the_exported_target(): void
    {
        $this->scheduleWith(scheduled: 14, manual: null, adjusted: false);
        $before = $this->export()['data'][0]['target'];

        $this->scheduleWith(scheduled: 45, manual: 45, adjusted: true);
        $after = $this->export()['data'][0]['target'];

        $this->assertSame($before, $after);
        $this->assertSame(11.5, $after);
    }

    public function test_no_schedule_column_is_exported_as_a_feature(): void
    {
        $this->scheduleWith(scheduled: 30, manual: 30, adjusted: true);

        $keys = array_keys($this->export()['data'][0]);
        sort($keys);

        // Exactly the manifest features, the target and the row identifiers.
        $this->assertSame(
            ['manuscript_id', 'page_count', 'predicted_at', 'subject_area', 'target'],
            $keys
        );
    }

    public function test_a_row_without_actual_days_is_not_exported_even_if_the_schedule_has_actuals(): void
    {
        // The schedule recorded an actual_duration, but the ML row has no
        // actual_days yet: the export must not fall back to the schedule.
        MlPrediction::where('manuscript_id', $this->manuscript->id)->update(['actual_days' => null]);
        $this->scheduleWith(scheduled: 30, manual: 30, adjusted: true);

        $this->assertSame(0, $this->export()['count']);
    }
}
