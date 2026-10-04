<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Journal;
use App\Models\User;
use App\Models\SubjectArea;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DemoJournalSeeder extends Seeder
{
    public const ABBREVIATION = 'ARJIT';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $editor = User::where('email', 'editor@manusight.test')->first() 
            ?? (class_exists(\Spatie\Permission\Models\Role::class) ? User::role('editor')->first() : null);

        $dummyTerms = <<<HTML
<p><strong>1. Originality:</strong> Authors confirm that the submitted manuscript represents entirely original work and has not been published elsewhere.</p>
<p><strong>2. Ethics:</strong> All research involving human subjects or automated algorithmic processing adheres to academic ethical standards and transparency guidelines.</p>
<p><strong>3. Open Access & Licensing:</strong> Accepted papers are published under the Creative Commons Attribution 4.0 International (CC-BY 4.0) license.</p>
HTML;

        $dummyGuidelines = <<<HTML
<p><strong>Reviewer Guidelines:</strong></p>
<ul>
    <li>Evaluate manuscript originality, methodological rigor, and scientific contribution.</li>
    <li>Provide detailed, constructive, and actionable feedback for the authors.</li>
    <li>Declare any potential conflicts of interest immediately upon receiving the review invitation.</li>
</ul>
HTML;

        // 4 Official Journals from EduHeart Dataset
        $journalsData = [
            [
                'id'                              => 1,
                'title'                           => 'Asian Research Journal of Information Technology',
                'abbreviation'                    => 'ARJIT',
                'acronym'                         => 'ARJIT',
                'description'                     => 'A peer-reviewed journal publishing research on Information Technology, Artificial Intelligence, Machine Learning, and Computer Systems.',
                'ref_prefix'                      => 'ARJIT',
                'ref_year'                        => 2026,
                'ref_digits'                      => 3,
                'ref_start_number'                => 1,
                'doi_prefix'                      => '10.12345/arjit',
                'doi_year'                        => 2026,
                'doi_start_number'                => 1,
                'is_active'                       => true,
                'terms_and_publication_agreement' => $dummyTerms,
                'reviewer_guidelines'             => $dummyGuidelines,
            ],
            [
                'id'                              => 2,
                'title'                           => 'Asian Research Journal of Education',
                'abbreviation'                    => 'ARJE',
                'acronym'                         => 'ARJE',
                'description'                     => 'Focuses on contemporary educational research, blended learning pedagogies, educational technology, and curriculum development.',
                'ref_prefix'                      => 'ARJE',
                'ref_year'                        => 2026,
                'ref_digits'                      => 3,
                'ref_start_number'                => 1,
                'doi_prefix'                      => '10.12345/arje',
                'doi_year'                        => 2026,
                'doi_start_number'                => 1,
                'is_active'                       => true,
                'terms_and_publication_agreement' => $dummyTerms,
                'reviewer_guidelines'             => $dummyGuidelines,
            ],
            [
                'id'                              => 3,
                'title'                           => 'Asian Research Journal of Business',
                'abbreviation'                    => 'ARJB',
                'acronym'                         => 'ARJB',
                'description'                     => 'An international venue for research in business management, accountancy, corporate governance, and economic policy.',
                'ref_prefix'                      => 'ARJB',
                'ref_year'                        => 2026,
                'ref_digits'                      => 3,
                'ref_start_number'                => 1,
                'doi_prefix'                      => '10.12345/arjb',
                'doi_year'                        => 2026,
                'doi_start_number'                => 1,
                'is_active'                       => true,
                'terms_and_publication_agreement' => $dummyTerms,
                'reviewer_guidelines'             => $dummyGuidelines,
            ],
            [
                'id'                              => 4,
                'title'                           => 'International Journal of Nursing, Healthcare and Hospital Administration',
                'abbreviation'                    => 'IJNHHA',
                'acronym'                         => 'IJNHHA',
                'description'                     => 'Dedicated to clinical practice, nursing leadership, hospital administration, and public health informatics.',
                'ref_prefix'                      => 'IJNHHA',
                'ref_year'                        => 2026,
                'ref_digits'                      => 3,
                'ref_start_number'                => 1,
                'doi_prefix'                      => '10.12345/ijnhha',
                'doi_year'                        => 2026,
                'doi_start_number'                => 1,
                'is_active'                       => true,
                'terms_and_publication_agreement' => $dummyTerms,
                'reviewer_guidelines'             => $dummyGuidelines,
            ],
        ];

        $journalColumns = Schema::getColumnListing('journals');
        $subjectAreaIds = class_exists(SubjectArea::class) && Schema::hasTable('subject_areas')
            ? SubjectArea::pluck('id')->all()
            : [];

        $reviewers = class_exists(\Spatie\Permission\Models\Role::class) 
            ? User::role('reviewer')->get() 
            : collect();

        foreach ($journalsData as $jData) {
            // Isasama lamang ang mga columns na talagang umiiral sa database table
            $filteredData = [];
            foreach ($jData as $col => $val) {
                if (in_array($col, $journalColumns)) {
                    $filteredData[$col] = $val;
                }
            }

            $journal = Journal::updateOrCreate(
                ['id' => $jData['id']],
                $filteredData
            );

            // Sync Subject Areas
            if (!empty($subjectAreaIds) && method_exists($journal, 'subjectAreas')) {
                $journal->subjectAreas()->sync($subjectAreaIds);
            }

            // Sync Staff (Editor at Reviewers)
            if (Schema::hasTable('journal_staff')) {
                if ($editor) {
                    DB::table('journal_staff')->updateOrInsert(
                        ['journal_id' => $journal->id, 'user_id' => $editor->id, 'role' => 'editor'],
                        ['created_at' => now(), 'updated_at' => now()]
                    );
                }

                foreach ($reviewers as $rev) {
                    DB::table('journal_staff')->updateOrInsert(
                        ['journal_id' => $journal->id, 'user_id' => $rev->id, 'role' => 'reviewer'],
                        ['created_at' => now(), 'updated_at' => now()]
                    );
                }
            }
        }
    }
}