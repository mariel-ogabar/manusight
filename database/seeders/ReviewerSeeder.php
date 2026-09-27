<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\SubjectArea;
use App\Models\Journal;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class ReviewerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $reviewerRole = Role::firstOrCreate(['name' => 'reviewer', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'deactivated', 'guard_name' => 'web']);

        $journal = Journal::first();
        $subjectAreas = SubjectArea::all()->keyBy('name');

        if ($subjectAreas->isEmpty()) {
            $this->command->warn('Walang nahanap na Subject Areas. Patakbuhin muna ang SubjectAreaSeeder.');
            return;
        }

        $reviewersData = [
            // =========================================================================
            // 1. PRIMARY SCENARIOS: TEST CALIBRATION PARA SA RECOMMENDATION ENGINE
            // =========================================================================

            // SCENARIO A: IDEAL TOP MATCH (Rank #1 Pick para sa Capstone ML Demo Paper)
            [
                'first_name'       => 'Ramon',
                'last_name'        => 'Santos',
                'email'            => 'ramon.santos@manusight.test',
                'contact_number'   => '09171234500',
                'orcid'            => '0000-0002-1825-0097',
                'address'          => 'Manila, Philippines',
                'availability'     => 'Available',
                'max_papers'       => 5,
                'current_workload' => 0, // Maluwag ang capacity
                'subject_areas'    => ['Information and Communications Technology', 'Science and Technology'],
                'keywords'         => ['machine learning', 'workflow optimization', 'peer review', 'timeline estimation', 'data science', 'artificial intelligence'],
            ],

            // SCENARIO B: PARTIAL MATCH (Rank #2 Pick)
            [
                'first_name'       => 'Elena',
                'last_name'        => 'Ramos',
                'email'            => 'reviewer.ramos@manusight.test',
                'contact_number'   => '09171234501',
                'orcid'            => '0000-0002-1825-0001',
                'address'          => 'Quezon City, Philippines',
                'availability'     => 'Available',
                'max_papers'       => 4,
                'current_workload' => 1,
                'subject_areas'    => ['Information and Communications Technology', 'Science and Technology'],
                'keywords'         => ['machine learning', 'natural language processing', 'predictive modeling', 'academic publishing', 'neural networks'],
            ],

            // SCENARIO C: WORKLOAD CAPACITY FILTER TEST (Tugma ang keywords pero puno ang capacity)
            [
                'first_name'       => 'Aris',
                'last_name'        => 'Ramos',
                'email'            => 'reviewer.aris@manusight.test',
                'contact_number'   => '09171234524',
                'orcid'            => '0000-0001-5234-8901',
                'address'          => 'Quezon City, Philippines',
                'availability'     => 'Available',
                'max_papers'       => 3,
                'current_workload' => 3, // PUNO NA: Dapat ma-filter out sa suggestions
                'subject_areas'    => ['Information and Communications Technology', 'Science and Technology'],
                'keywords'         => ['machine learning', 'data science', 'predictive modeling', 'workflow optimization'],
            ],

            // SCENARIO D: AVAILABILITY STATUS FILTER TEST (Tugma ang area pero Not Available)
            [
                'first_name'       => 'Grace',
                'last_name'        => 'Dizon',
                'email'            => 'reviewer.dizon@manusight.test',
                'contact_number'   => '09171234503',
                'orcid'            => '0000-0002-1825-0003',
                'address'          => 'Pasig City, Philippines',
                'availability'     => 'Not Available', // INACTIVE: Dapat ma-filter out sa suggestions
                'max_papers'       => 2,
                'current_workload' => 0,
                'subject_areas'    => ['Information and Communications Technology'],
                'keywords'         => ['software engineering', 'database systems', 'web development'],
            ],

            // =========================================================================
            // 2. ADDITIONAL DISCIPLINE CANDIDATES (Para sa ibang demo papers)
            // =========================================================================

            // Para sa Education Manuscript
            [
                'first_name'       => 'Elena',
                'last_name'        => 'Castro',
                'email'            => 'reviewer.castro@manusight.test',
                'contact_number'   => '09171234522',
                'orcid'            => '0000-0003-0912-4456',
                'address'          => 'Manila, Philippines',
                'availability'     => 'Available',
                'max_papers'       => 3,
                'current_workload' => 0,
                'subject_areas'    => ['Education', 'Information and Communications Technology'],
                'keywords'         => ['blended learning', 'educational technology', 'pedagogy', 'higher education', 'technical curriculum'],
            ],

            // Para sa Health Sciences Manuscript
            [
                'first_name'       => 'Maria Clara',
                'last_name'        => 'Reyes',
                'email'            => 'reviewer.reyes.health@manusight.test',
                'contact_number'   => '09171234523',
                'orcid'            => '0000-0002-7788-3344',
                'address'          => 'Quezon City, Philippines',
                'availability'     => 'Available',
                'max_papers'       => 4,
                'current_workload' => 0,
                'subject_areas'    => ['Health', 'Information and Communications Technology'],
                'keywords'         => ['telemedicine', 'health informatics', 'digital health records', 'primary care', 'clinical data'],
            ],

            // ICT & Engineering Candidates
            [
                'first_name'       => 'Fernando',
                'last_name'        => 'Bautista',
                'email'            => 'reviewer.bautista@manusight.test',
                'contact_number'   => '09171234502',
                'orcid'            => '0000-0002-1825-0002',
                'address'          => 'Manila, Philippines',
                'availability'     => 'Available',
                'max_papers'       => 4,
                'current_workload' => 1,
                'subject_areas'    => ['Information and Communications Technology', 'Engineering'],
                'keywords'         => ['cloud computing', 'cybersecurity', 'internet of things', 'computer networks', 'software engineering'],
            ],
            [
                'first_name'       => 'Hector',
                'last_name'        => 'Villanueva',
                'email'            => 'reviewer.villanueva@manusight.test',
                'contact_number'   => '09171234504',
                'orcid'            => '0000-0002-1825-0004',
                'address'          => 'Laguna, Philippines',
                'availability'     => 'Available',
                'max_papers'       => 3,
                'current_workload' => 0,
                'subject_areas'    => ['Engineering', 'Industrial Arts'],
                'keywords'         => ['robotics', 'automation', 'control systems', 'manufacturing'],
            ],
            [
                'first_name'       => 'Irene',
                'last_name'        => 'Morales',
                'email'            => 'reviewer.morales@manusight.test',
                'contact_number'   => '09171234505',
                'orcid'            => '0000-0002-1825-0005',
                'address'          => 'Cavite, Philippines',
                'availability'     => 'Available',
                'max_papers'       => 3,
                'current_workload' => 1,
                'subject_areas'    => ['Engineering', 'Science and Technology'],
                'keywords'         => ['renewable energy', 'embedded systems', 'signal processing', 'power systems'],
            ],

            // Business & Accountancy Candidates
            [
                'first_name'       => 'Arlene',
                'last_name'        => 'Reyes',
                'email'            => 'reviewer.reyes@manusight.test',
                'contact_number'   => '09171234508',
                'orcid'            => '0000-0002-1825-0008',
                'address'          => 'Makati City, Philippines',
                'availability'     => 'Available',
                'max_papers'       => 3,
                'current_workload' => 0,
                'subject_areas'    => ['Accountancy', 'Business and Management'],
                'keywords'         => ['financial accounting', 'auditing', 'corporate governance', 'taxation'],
            ],
            [
                'first_name'       => 'Bernardo',
                'last_name'        => 'Santos',
                'email'            => 'reviewer.santos@manusight.test',
                'contact_number'   => '09171234509',
                'orcid'            => '0000-0002-1825-0009',
                'address'          => 'Taguig City, Philippines',
                'availability'     => 'Available',
                'max_papers'       => 3,
                'current_workload' => 0,
                'subject_areas'    => ['Accountancy'],
                'keywords'         => ['forensic accounting', 'tax compliance', 'management accounting'],
            ],
            [
                'first_name'       => 'Cecilia',
                'last_name'        => 'Cruz',
                'email'            => 'reviewer.cruz@manusight.test',
                'contact_number'   => '09171234510',
                'orcid'            => '0000-0002-1825-0010',
                'address'          => 'Mandaluyong City, Philippines',
                'availability'     => 'Available',
                'max_papers'       => 3,
                'current_workload' => 0,
                'subject_areas'    => ['Business and Management', 'Social Sciences'],
                'keywords'         => ['organizational behavior', 'strategic management', 'human resource'],
            ],

            // Mathematics & Science Candidates
            [
                'first_name'       => 'Jaime',
                'last_name'        => 'Castillo',
                'email'            => 'reviewer.castillo@manusight.test',
                'contact_number'   => '09171234512',
                'orcid'            => '0000-0002-1825-0012',
                'address'          => 'Quezon City, Philippines',
                'availability'     => 'Available',
                'max_papers'       => 3,
                'current_workload' => 0,
                'subject_areas'    => ['Mathematics', 'Science and Technology'],
                'keywords'         => ['numerical analysis', 'applied mathematics', 'optimization', 'statistical modeling'],
            ],
            [
                'first_name'       => 'Victor',
                'last_name'        => 'De Leon',
                'email'            => 'reviewer.deleon@manusight.test',
                'contact_number'   => '09171234514',
                'orcid'            => '0000-0002-1825-0014',
                'address'          => 'Laguna, Philippines',
                'availability'     => 'Available',
                'max_papers'       => 3,
                'current_workload' => 0,
                'subject_areas'    => ['Science and Technology'],
                'keywords'         => ['environmental science', 'biotechnology', 'applied chemistry', 'remote sensing'],
            ],

            // Social Sciences & Humanities Candidates
            [
                'first_name'       => 'Leandro',
                'last_name'        => 'Flores',
                'email'            => 'reviewer.flores@manusight.test',
                'contact_number'   => '09171234515',
                'orcid'            => '0000-0002-1825-0015',
                'address'          => 'Manila, Philippines',
                'availability'     => 'Available',
                'max_papers'       => 3,
                'current_workload' => 0,
                'subject_areas'    => ['Social Sciences', 'Humanities'],
                'keywords'         => ['sociology', 'public policy', 'community development', 'social research'],
            ],
            [
                'first_name'       => 'Noel',
                'last_name'        => 'Salonga',
                'email'            => 'reviewer.salonga@manusight.test',
                'contact_number'   => '09171234517',
                'orcid'            => '0000-0002-1825-0017',
                'address'          => 'Sta. Mesa, Manila, Philippines',
                'availability'     => 'Available',
                'max_papers'       => 3,
                'current_workload' => 0,
                'subject_areas'    => ['Humanities'],
                'keywords'         => ['applied linguistics', 'philippine literature', 'discourse analysis', 'cultural studies'],
            ],
        ];

        $expertiseTable = Schema::hasTable('reviewer_expertises') ? 'reviewer_expertises' : 'reviewer_expertise';

        foreach ($reviewersData as $rData) {
            $user = User::updateOrCreate(
                ['email' => $rData['email']],
                [
                    'first_name'        => $rData['first_name'],
                    'last_name'         => $rData['last_name'],
                    'password'          => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );

            // Assign Spatie Role
            if (!$user->hasRole('reviewer')) {
                $user->assignRole($reviewerRole);
            }

            // I-attach sa Journal Staff para searchable sa recommendation panel
            if ($journal && Schema::hasTable('journal_staff')) {
                DB::table('journal_staff')->updateOrInsert(
                    ['journal_id' => $journal->id, 'user_id' => $user->id, 'role' => 'reviewer'],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }

            // Reviewer Profile 
            if (Schema::hasTable('reviewer_profiles')) {
                $profileColumns = Schema::getColumnListing('reviewer_profiles');

                $candidateProfile = [
                    'max_papers'       => $rData['max_papers'],
                    'availability'     => $rData['availability'],
                    'current_workload' => $rData['current_workload'] ?? 0,
                    'contact_number'   => $rData['contact_number'],
                    'orcid'            => $rData['orcid'],
                    'address'          => $rData['address'],
                    'updated_at'       => now(),
                ];

                $filteredProfile = [];
                foreach ($candidateProfile as $col => $val) {
                    if (in_array($col, $profileColumns)) {
                        $filteredProfile[$col] = $val;
                    }
                }

                DB::table('reviewer_profiles')->updateOrInsert(
                    ['user_id' => $user->id],
                    $filteredProfile
                );
            }

            // Subject Areas Link
            if (Schema::hasTable('reviewer_subject_area')) {
                DB::table('reviewer_subject_area')->where('user_id', $user->id)->delete();
                foreach ($rData['subject_areas'] as $areaName) {
                    if (isset($subjectAreas[$areaName])) {
                        DB::table('reviewer_subject_area')->insert([
                            'user_id'         => $user->id,
                            'subject_area_id' => $subjectAreas[$areaName]->id,
                        ]);
                    }
                }
            }

            // Reviewer Expertises Link
            if (Schema::hasTable($expertiseTable)) {
                DB::table($expertiseTable)->where('user_id', $user->id)->delete();
                foreach ($rData['keywords'] as $kw) {
                    DB::table($expertiseTable)->insert([
                        'user_id'    => $user->id,
                        'keyword'    => strtolower(trim($kw)),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }
}