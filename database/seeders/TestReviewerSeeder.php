<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\SubjectArea;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class TestReviewerSeeder extends Seeder
{
    public function run(): void
    {
        // Kunin ang mga totoong subject areas
        $sciTech = SubjectArea::where('name', 'Science and Technology')->first();
        $ict = SubjectArea::where('name', 'Information and Communications Technology')->first();

        // 1. Reviewer 1: Rafael Santos (Available)
        $reviewer1 = User::updateOrCreate(
            ['email' => 'reviewer1@manusight.test'],
            [
                'first_name' => 'Rafael',
                'last_name' => 'Santos',
                'password' => Hash::make('password'),
            ]
        );

        if (!$reviewer1->hasRole('reviewer')) {
            $reviewer1->assignRole('reviewer');
        }

        DB::table('reviewer_profiles')->updateOrInsert(
            ['user_id' => $reviewer1->id],
            [
                'max_papers' => 3,
                'availability' => 'Available',
                'contact_number' => '09171000004',
                'orcid' => '0000-0002-0006-0001',
                'address' => 'Manila, Philippines',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        // Linisin at i-re-insert ang subject areas
        DB::table('reviewer_subject_area')->where('user_id', $reviewer1->id)->delete();
        if ($sciTech) {
            DB::table('reviewer_subject_area')->insert(['user_id' => $reviewer1->id, 'subject_area_id' => $sciTech->id]);
        }
        if ($ict) {
            DB::table('reviewer_subject_area')->insert(['user_id' => $reviewer1->id, 'subject_area_id' => $ict->id]);
        }

        // Linisin at i-re-insert ang expertise keywords
        DB::table('reviewer_expertises')->where('user_id', $reviewer1->id)->delete();
        DB::table('reviewer_expertises')->insert([
            ['user_id' => $reviewer1->id, 'keyword' => 'machine learning', 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => $reviewer1->id, 'keyword' => 'artificial intelligence', 'created_at' => now(), 'updated_at' => now()],
        ]);


        // 2. Reviewer 2: Elena Cruz ('Not Available' - Hard Filter test)
        $reviewer2 = User::updateOrCreate(
            ['email' => 'elena.cruz@manusight.test'],
            [
                'first_name' => 'Elena',
                'last_name' => 'Cruz',
                'password' => Hash::make('password'),
            ]
        );

        if (!$reviewer2->hasRole('reviewer')) {
            $reviewer2->assignRole('reviewer');
        }

        DB::table('reviewer_profiles')->updateOrInsert(
            ['user_id' => $reviewer2->id],
            [
                'max_papers' => 2,
                'availability' => 'Not Available',
                'contact_number' => '09171000005',
                'orcid' => '0000-0002-0007-0001',
                'address' => 'Quezon City, Philippines',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        DB::table('reviewer_subject_area')->where('user_id', $reviewer2->id)->delete();
        if ($sciTech) {
            DB::table('reviewer_subject_area')->insert(['user_id' => $reviewer2->id, 'subject_area_id' => $sciTech->id]);
        }

        DB::table('reviewer_expertises')->where('user_id', $reviewer2->id)->delete();
        DB::table('reviewer_expertises')->insert([
            ['user_id' => $reviewer2->id, 'keyword' => 'artificial intelligence', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}