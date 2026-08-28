<?php

namespace Database\Seeders;

use App\Models\AuthorProfile;
use App\Models\ReviewerExpertise;
use App\Models\ReviewerProfile;
// use App\Models\SubjectArea; // uncomment once subject areas are assigned here again
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates one demo user per role so WorkflowDemoSeeder never has to
 * create-and-assign users inline. Safe to re-run (updateOrCreate on email).
 *
 * All demo accounts share the same password: Demo1234!
 */
class DemoUsersSeeder extends Seeder
{
    public const PASSWORD = 'Demo1234!';

    public function run(): void
    {
        $publicationDirector = $this->makeUser('Patricia', 'Santos', 'publicationdirector@manusight.test');
        $publicationDirector->syncRoles(['publication_director']);

        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', '09171000001');
        $eic->syncRoles(['eic']);

        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test');
        $author->syncRoles(['author']);
        AuthorProfile::updateOrCreate(
            ['user_id' => $author->id],
            [
                'contact_no' => '09171000002',
                'affiliation' => 'Polytechnic University of the Philippines',
                'orcid_id' => '0000-0001-2345-6789',
                'biography' => 'Demo author account seeded for workflow testing.',
                'address' => 'Manila, Philippines',
            ]
        );

        $editor = $this->makeUser('Ederic', 'Torres', 'editor@manusight.test');
        $editor->syncRoles(['editor']);

        // Reviewers - three, so multi-reviewer assignment scenarios have enough pool
        $reviewer1 = $this->makeUser('Rafael', 'Santos', 'reviewer1@manusight.test');
        $reviewer1->syncRoles(['reviewer']);
        // $this->makeReviewerProfile($reviewer1, '09171000004', 'Science and Technology', ['machine learning', 'data science', 'artificial intelligence']);
        $this->makeReviewerProfile($reviewer1, '09171000004', ['machine learning', 'data science', 'artificial intelligence']);

        $reviewer2 = $this->makeUser('Rowena', 'Delos Reyes', 'reviewer2@manusight.test');
        $reviewer2->syncRoles(['reviewer']);
        // $this->makeReviewerProfile($reviewer2, '09171000005', 'Information and Communications Technology', ['software engineering', 'web development', 'requirements engineering']);
        $this->makeReviewerProfile($reviewer2, '09171000005', ['software engineering', 'web development', 'requirements engineering']);

        $reviewer3 = $this->makeUser('Ramon', 'Villanueva', 'reviewer3@manusight.test');
        $reviewer3->syncRoles(['reviewer']);
        // $this->makeReviewerProfile($reviewer3, '09171000006', 'Engineering', ['networking', 'cybersecurity', 'cloud computing']);
        $this->makeReviewerProfile($reviewer3, '09171000006', ['networking', 'cybersecurity', 'cloud computing']);

        $twgCoordinator = $this->makeUser('Trisha', 'Manalo', 'twgcoordinator@manusight.test');
        $twgCoordinator->syncRoles(['twg_coordinator']);

        $twgCopyeditor = $this->makeUser('Carlo', 'Ramos', 'twgcopyeditor@manusight.test');
        $twgCopyeditor->syncRoles(['twg_member']);

        $twgTypesetter = $this->makeUser('Tina', 'Bautista', 'twgtypesetter@manusight.test');
        $twgTypesetter->syncRoles(['twg_member']);

    }

    private function makeUser(string $first, string $last, string $email): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'first_name' => $first,
                'last_name' => $last,
                'password' => Hash::make(self::PASSWORD),
                'email_verified_at' => now(),
            ]
        );
    }

    private function makeReviewerProfile(User $reviewer, string $contactNumber, array $expertiseKeywords): void
    {
        ReviewerProfile::updateOrCreate(
            ['user_id' => $reviewer->id],
            [
                'contact_number' => $contactNumber,
                'orcid' => '0000-0002-' . str_pad((string) $reviewer->id, 4, '0', STR_PAD_LEFT) . '-0001',
                'address' => 'Manila, Philippines',
                'max_papers' => 3,
                'availability' => 'Available',
            ]
        );

        // Subject area(s) — assigned manually via the reviewer's profile page for now.
        // $subjectArea = SubjectArea::firstOrCreate(['name' => $subjectAreaName]);
        // $reviewer->subjectAreas()->syncWithoutDetaching([$subjectArea->id]);

        foreach ($expertiseKeywords as $keyword) {
            ReviewerExpertise::firstOrCreate([
                'user_id' => $reviewer->id,
                'keyword' => $keyword,
            ]);
        }
    }
}