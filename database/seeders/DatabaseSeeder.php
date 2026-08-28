<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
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
            AdminUserSeeder::class,
            DemoUsersSeeder::class,

            // Skipped for now — content will be entered manually through the app:
            // SubjectAreaSeeder::class,
            // DemoJournalSeeder::class,
            // WorkflowDemoSeeder::class,
        ]);
    }
}