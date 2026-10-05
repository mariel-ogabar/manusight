<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            SubjectAreaSeeder::class,
            DemoJournalSeeder::class,
            AdminUserSeeder::class,
            ReviewerSeeder::class,
            AuthorSeeder::class,
            DemoUsersSeeder::class,
            WorkflowDemoSeeder::class,
            WorkflowTimelineDemoSeeder::class,
            TimelineMonitoringDemoSeeder::class,
            NeedsAttentionDemoSeeder::class,
        ]);
    }
}