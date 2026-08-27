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
            'Accountancy',
            'Social Sciences',
            'Business and Management',
            'Science and Technology',
            'Engineering',
            'Mathematics',
            'Humanities',
            'Home Economics',
            'Information and Communications Technology',
            'Industrial Arts',
        ];

        foreach ($subjectAreas as $area) {
            SubjectArea::firstOrCreate(['name' => $area]);
        }
    }
}