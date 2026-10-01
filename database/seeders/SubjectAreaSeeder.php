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
            'Business',
            'Science and Technology',
            'Engineering',
            'Health',
            'Humanities',
        ];

        foreach ($subjectAreas as $area) {
            SubjectArea::firstOrCreate(['name' => $area]);
        }
    }
}