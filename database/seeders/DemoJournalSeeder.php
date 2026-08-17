<?php

namespace Database\Seeders;

use App\Models\Journal;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Creates the demo journal that WorkflowDemoSeeder attaches manuscripts to.
 * Depends on DemoUsersSeeder having already run (needs eic/twg_coordinator users).
 */
class DemoJournalSeeder extends Seeder
{
    public const ABBREVIATION = 'MSIGHT-DEMO';

    public function run(): void
    {
        $eic = User::where('email', 'eic@manusight.test')->first();
        $twgCoordinator = User::where('email', 'twgcoordinator@manusight.test')->first();

        if (!$eic || !$twgCoordinator) {
            $this->command?->warn('DemoJournalSeeder skipped: run DemoUsersSeeder first.');
            return;
        }

        Journal::updateOrCreate(
            ['abbreviation' => self::ABBREVIATION],
            [
                'title' => 'Journal of Applied Computing (Demo)',
                'acronym' => 'JAC',
                'online_issn' => '1234-5678',
                'print_issn' => '8765-4321',
                'description' => 'Seeded demo journal used to exercise every MANUSIGHT workflow stage without manual data entry.',
                'ref_prefix' => 'JAC',
                'ref_year' => (string) now()->year,
                'ref_digits' => 4,
                'is_active' => true,
                'eic_id' => $eic->id,
                'twg_coordinator_id' => $twgCoordinator->id,
            ]
        );
    }
}