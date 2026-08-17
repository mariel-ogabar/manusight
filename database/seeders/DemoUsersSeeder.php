<?php

namespace Database\Seeders;

use App\Models\AuthorProfile;
use App\Models\ReviewerExpertise;
use App\Models\ReviewerProfile;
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
        $this->makeReviewerProfile($reviewer1, '09171000004', 'Data Science', ['machine learning', 'data science', 'artificial intelligence']);

        $reviewer2 = $this->makeUser('Rowena', 'Delos Reyes', 'reviewer2@manusight.test');
        $reviewer2->syncRoles(['reviewer']);
        $this->makeReviewerProfile($reviewer2, '09171000005', 'Software Engineering', ['software engineering', 'web development', 'requirements engineering']);

        $reviewer3 = $this->makeUser('Ramon', 'Villanueva', 'reviewer3@manusight.test');
        $reviewer3->syncRoles(['reviewer']);
        $this->makeReviewerProfile($reviewer3, '09171000006', 'Networking', ['networking', 'cybersecurity', 'cloud computing']);

        $twgCoordinator = $this->makeUser('Trisha', 'Manalo', 'twgcoordinator@manusight.test');
        $twgCoordinator->syncRoles(['twg_coordinator']);

        // Both accounts below hold the same 'twg_member' role - which one
        // acts as copyeditor vs typesetter on a given manuscript is decided
        // per-manuscript via assigned_copyeditor_id / assigned_typesetter_id
        // (see WorkflowDemoSeeder), not by a separate Spatie role.
        $twgCopyeditor = $this->makeUser('Carlo', 'Ramos', 'twgcopyeditor@manusight.test');
        $twgCopyeditor->syncRoles(['twg_member']);

        $twgTypesetter = $this->makeUser('Tina', 'Bautista', 'twgtypesetter@manusight.test');
        $twgTypesetter->syncRoles(['twg_member']);

        // No 'publication_director' demo account - that role has no working
        // dashboard route yet (see RoleSeeder), so a seeded login for it
        // would just dead-end after signing in.
    }

    /**
     * NOTE: 'contact_number' no longer lives on the users table - it was
     * moved out (along with biography/orcid_id/address) by the
     * remove_profile_columns_from_users_table migration. Those fields now
     * live on author_profiles / reviewer_profiles instead, so this method
     * only touches columns that still exist on users.
     */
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

    private function makeReviewerProfile(User $reviewer, string $contactNumber, string $subject, array $expertiseKeywords): void
    {
        ReviewerProfile::updateOrCreate(
            ['user_id' => $reviewer->id],
            [
                'contact_number' => $contactNumber,
                'orcid' => '0000-0002-' . str_pad((string) $reviewer->id, 4, '0', STR_PAD_LEFT) . '-0001',
                'address' => 'Manila, Philippines',
                'subject' => $subject,
                'max_papers' => 3,
                'availability' => 'Available',
            ]
        );

        foreach ($expertiseKeywords as $keyword) {
            ReviewerExpertise::firstOrCreate([
                'user_id' => $reviewer->id,
                'keyword' => $keyword,
            ]);
        }
    }
}