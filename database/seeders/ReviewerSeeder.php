<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\SubjectArea;
use App\Models\Manuscript;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class ReviewerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $reviewerRole = Role::firstOrCreate(['name' => 'reviewer']);
        Permission::firstOrCreate(['name' => 'deactivated']);

        $subjectAreas = SubjectArea::all()->keyBy('name');

        if ($subjectAreas->isEmpty()) {
            $this->command->warn('Walang nahanap na Subject Areas. Patakbuhin muna ang SubjectAreaSeeder.');
            return;
        }

        $reviewersData = [
            // --- ICT & SCIENCE & TECH ---
            [
                'first_name'     => 'Elena',
                'last_name'      => 'Ramos',
                'email'          => 'reviewer.ramos@manusight.test',
                'contact_number' => '09171234501',
                'orcid'          => '0000-0002-1825-0001',
                'address'        => 'Quezon City, Philippines',
                'availability'   => 'Available',
                'max_papers'     => 3,
                'subject_areas'  => ['Information and Communications Technology', 'Science and Technology'],
                'keywords'       => ['machine learning', 'artificial intelligence', 'natural language processing', 'data science'],
            ],
            [
                'first_name'     => 'Fernando',
                'last_name'      => 'Bautista',
                'email'          => 'reviewer.bautista@manusight.test',
                'contact_number' => '09171234502',
                'orcid'          => '0000-0002-1825-0002',
                'address'        => 'Manila, Philippines',
                'availability'   => 'Available',
                'max_papers'     => 4,
                'subject_areas'  => ['Information and Communications Technology', 'Engineering'],
                'keywords'       => ['cloud computing', 'cybersecurity', 'internet of things', 'computer networks'],
            ],
            [
                'first_name'     => 'Grace',
                'last_name'      => 'Dizon',
                'email'          => 'reviewer.dizon@manusight.test',
                'contact_number' => '09171234503',
                'orcid'          => '0000-0002-1825-0003',
                'address'        => 'Pasig City, Philippines',
                'availability'   => 'Not Available', // Test Hard Filter
                'max_papers'     => 2,
                'subject_areas'  => ['Information and Communications Technology'],
                'keywords'       => ['software engineering', 'database systems', 'web development'],
            ],

            // --- ENGINEERING & INDUSTRIAL ARTS ---
            [
                'first_name'     => 'Hector',
                'last_name'      => 'Villanueva',
                'email'          => 'reviewer.villanueva@manusight.test',
                'contact_number' => '09171234504',
                'orcid'          => '0000-0002-1825-0004',
                'address'        => 'Laguna, Philippines',
                'availability'   => 'Available',
                'max_papers'     => 3,
                'subject_areas'  => ['Engineering', 'Industrial Arts'],
                'keywords'       => ['robotics', 'automation', 'control systems', 'manufacturing'],
            ],
            [
                'first_name'     => 'Irene',
                'last_name'      => 'Morales',
                'email'          => 'reviewer.morales@manusight.test',
                'contact_number' => '09171234505',
                'orcid'          => '0000-0002-1825-0005',
                'address'        => 'Cavite, Philippines',
                'availability'   => 'Available',
                'max_papers'     => 3,
                'subject_areas'  => ['Engineering', 'Science and Technology'],
                'keywords'       => ['renewable energy', 'embedded systems', 'signal processing', 'power systems'],
            ],
            [
                'first_name'     => 'Samuel',
                'last_name'      => 'Tolentino',
                'email'          => 'reviewer.tolentino@manusight.test',
                'contact_number' => '09171234506',
                'orcid'          => '0000-0002-1825-0006',
                'address'        => 'Batangas, Philippines',
                'availability'   => 'Available',
                'max_papers'     => 4,
                'subject_areas'  => ['Industrial Arts', 'Engineering'],
                'keywords'       => ['computer-aided drafting', 'cad/cam', 'material science', 'manufacturing technology'],
            ],
            [
                'first_name'     => 'Teresa',
                'last_name'      => 'Valenzuela',
                'email'          => 'reviewer.valenzuela@manusight.test',
                'contact_number' => '09171234507',
                'orcid'          => '0000-0002-1825-0007',
                'address'        => 'Rizal, Philippines',
                'availability'   => 'Not Available',
                'max_papers'     => 2,
                'subject_areas'  => ['Industrial Arts'],
                'keywords'       => ['industrial safety', 'technical drafting', 'fabrication'],
            ],

            // --- ACCOUNTANCY & BUSINESS ---
            [
                'first_name'     => 'Arlene',
                'last_name'      => 'Reyes',
                'email'          => 'reviewer.reyes@manusight.test',
                'contact_number' => '09171234508',
                'orcid'          => '0000-0002-1825-0008',
                'address'        => 'Makati City, Philippines',
                'availability'   => 'Available',
                'max_papers'     => 3,
                'subject_areas'  => ['Accountancy', 'Business and Management'],
                'keywords'       => ['financial accounting', 'auditing', 'corporate governance', 'taxation'],
            ],
            [
                'first_name'     => 'Bernardo',
                'last_name'      => 'Santos',
                'email'          => 'reviewer.santos@manusight.test',
                'contact_number' => '09171234509',
                'orcid'          => '0000-0002-1825-0009',
                'address'        => 'Taguig City, Philippines',
                'availability'   => 'Available',
                'max_papers'     => 3,
                'subject_areas'  => ['Accountancy'],
                'keywords'       => ['forensic accounting', 'tax compliance', 'management accounting'],
            ],
            [
                'first_name'     => 'Cecilia',
                'last_name'      => 'Cruz',
                'email'          => 'reviewer.cruz@manusight.test',
                'contact_number' => '09171234510',
                'orcid'          => '0000-0002-1825-0010',
                'address'        => 'Mandaluyong City, Philippines',
                'availability'   => 'Available',
                'max_papers'     => 3,
                'subject_areas'  => ['Business and Management', 'Social Sciences'],
                'keywords'       => ['organizational behavior', 'strategic management', 'human resource'],
            ],
            [
                'first_name'     => 'Danilo',
                'last_name'      => 'Mendoza',
                'email'          => 'reviewer.mendoza@manusight.test',
                'contact_number' => '09171234511',
                'orcid'          => '0000-0002-1825-0011',
                'address'        => 'San Juan City, Philippines',
                'availability'   => 'Not Available',
                'max_papers'     => 2,
                'subject_areas'  => ['Business and Management'],
                'keywords'       => ['marketing analytics', 'supply chain', 'consumer behavior'],
            ],

            // --- MATHEMATICS & SCIENCE ---
            [
                'first_name'     => 'Jaime',
                'last_name'      => 'Castillo',
                'email'          => 'reviewer.castillo@manusight.test',
                'contact_number' => '09171234512',
                'orcid'          => '0000-0002-1825-0012',
                'address'        => 'Quezon City, Philippines',
                'availability'   => 'Available',
                'max_papers'     => 3,
                'subject_areas'  => ['Mathematics', 'Science and Technology'],
                'keywords'       => ['numerical analysis', 'applied mathematics', 'optimization', 'statistical modeling'],
            ],
            [
                'first_name'     => 'Kristine',
                'last_name'      => 'Aquino',
                'email'          => 'reviewer.aquino@manusight.test',
                'contact_number' => '09171234513',
                'orcid'          => '0000-0002-1825-0013',
                'address'        => 'Marikina City, Philippines',
                'availability'   => 'Available',
                'max_papers'     => 3,
                'subject_areas'  => ['Mathematics'],
                'keywords'       => ['probability and statistics', 'biostatistics', 'graph theory'],
            ],
            [
                'first_name'     => 'Victor',
                'last_name'      => 'De Leon',
                'email'          => 'reviewer.deleon@manusight.test',
                'contact_number' => '09171234514',
                'orcid'          => '0000-0002-1825-0014',
                'address'        => 'Laguna, Philippines',
                'availability'   => 'Available',
                'max_papers'     => 3,
                'subject_areas'  => ['Science and Technology'],
                'keywords'       => ['environmental science', 'biotechnology', 'applied chemistry', 'remote sensing'],
            ],

            // --- SOCIAL SCIENCES & HUMANITIES ---
            [
                'first_name'     => 'Leandro',
                'last_name'      => 'Flores',
                'email'          => 'reviewer.flores@manusight.test',
                'contact_number' => '09171234515',
                'orcid'          => '0000-0002-1825-0015',
                'address'        => 'Manila, Philippines',
                'availability'   => 'Available',
                'max_papers'     => 3,
                'subject_areas'  => ['Social Sciences', 'Humanities'],
                'keywords'       => ['sociology', 'public policy', 'community development', 'social research'],
            ],
            [
                'first_name'     => 'Maria Theresa',
                'last_name'      => 'Navarro',
                'email'          => 'reviewer.navarro@manusight.test',
                'contact_number' => '09171234516',
                'orcid'          => '0000-0002-1825-0016',
                'address'        => 'Quezon City, Philippines',
                'availability'   => 'Available',
                'max_papers'     => 3,
                'subject_areas'  => ['Social Sciences'],
                'keywords'       => ['political science', 'governance', 'development studies', 'international relations'],
            ],
            [
                'first_name'     => 'Noel',
                'last_name'      => 'Salonga',
                'email'          => 'reviewer.salonga@manusight.test',
                'contact_number' => '09171234517',
                'orcid'          => '0000-0002-1825-0017',
                'address'        => 'Sta. Mesa, Manila, Philippines',
                'availability'   => 'Available',
                'max_papers'     => 3,
                'subject_areas'  => ['Humanities'],
                'keywords'       => ['applied linguistics', 'philippine literature', 'discourse analysis', 'cultural studies'],
            ],
            [
                'first_name'     => 'Olivia',
                'last_name'      => 'Perez',
                'email'          => 'reviewer.perez@manusight.test',
                'contact_number' => '09171234518',
                'orcid'          => '0000-0002-1825-0018',
                'address'        => 'Valenzuela City, Philippines',
                'availability'   => 'Not Available',
                'max_papers'     => 2,
                'subject_areas'  => ['Humanities', 'Social Sciences'],
                'keywords'       => ['ethics', 'philosophy of technology', 'media studies'],
            ],

            // --- HOME ECONOMICS ---
            [
                'first_name'     => 'Patricia',
                'last_name'      => 'Gonzales',
                'email'          => 'reviewer.gonzales@manusight.test',
                'contact_number' => '09171234519',
                'orcid'          => '0000-0002-1825-0019',
                'address'        => 'Caloocan City, Philippines',
                'availability'   => 'Available',
                'max_papers'     => 3,
                'subject_areas'  => ['Home Economics'],
                'keywords'       => ['food science', 'nutrition', 'food safety', 'culinary technology'],
            ],
            [
                'first_name'     => 'Ramon',
                'last_name'      => 'Garcia',
                'email'          => 'reviewer.garcia@manusight.test',
                'contact_number' => '09171234520',
                'orcid'          => '0000-0002-1825-0020',
                'address'        => 'Paranaque City, Philippines',
                'availability'   => 'Available',
                'max_papers'     => 3,
                'subject_areas'  => ['Home Economics', 'Business and Management'],
                'keywords'       => ['hospitality management', 'tourism studies', 'consumer economics'],
            ],
            [
                'first_name'     => 'Xander',
                'last_name'      => 'Pascual',
                'email'          => 'reviewer.pascual@manusight.test',
                'contact_number' => '09171234521',
                'orcid'          => '0000-0002-1825-0021',
                'address'        => 'Muntinlupa City, Philippines',
                'availability'   => 'Available',
                'max_papers'     => 4,
                'subject_areas'  => ['Accountancy', 'Mathematics'],
                'keywords'       => ['econometrics', 'actuarial science', 'risk analysis', 'quantitative finance'],
            ],
        ];

        foreach ($reviewersData as $rData) {
            $user = User::updateOrCreate(
                ['email' => $rData['email']],
                [
                    'first_name' => $rData['first_name'],
                    'last_name'  => $rData['last_name'],
                    'password'   => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );

            // Role assignment
            if (!$user->hasRole('reviewer')) {
                $user->assignRole($reviewerRole);
            }

            // Reviewer Profile (Direct DB table gamit ang availability at max_papers)
            DB::table('reviewer_profiles')->updateOrInsert(
                ['user_id' => $user->id],
                [
                    'max_papers'     => $rData['max_papers'],
                    'availability'   => $rData['availability'],
                    'contact_number' => $rData['contact_number'],
                    'orcid'          => $rData['orcid'],
                    'address'        => $rData['address'],
                    'updated_at'     => now(),
                ]
            );

            // Subject Areas (Direct DB table)
            DB::table('reviewer_subject_area')->where('user_id', $user->id)->delete();
            foreach ($rData['subject_areas'] as $areaName) {
                if (isset($subjectAreas[$areaName])) {
                    DB::table('reviewer_subject_area')->insert([
                        'user_id'         => $user->id,
                        'subject_area_id' => $subjectAreas[$areaName]->id,
                    ]);
                }
            }

            // Reviewer Expertises (Direct DB table)
            DB::table('reviewer_expertises')->where('user_id', $user->id)->delete();
            foreach ($rData['keywords'] as $kw) {
                DB::table('reviewer_expertises')->insert([
                    'user_id'    => $user->id,
                    'keyword'    => strtolower($kw),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}