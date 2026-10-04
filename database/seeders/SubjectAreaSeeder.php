<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SubjectArea;

class SubjectAreaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $subjectAreas = [
            'Education',
            'Business, Management & Accountancy',
            'Nursing & Health Sciences',
            'Science & Technology',
            'Social Sciences & Humanities',
        ];

        foreach ($subjectAreas as $area) {
            SubjectArea::firstOrCreate(['name' => $area]);
        }
    }
}