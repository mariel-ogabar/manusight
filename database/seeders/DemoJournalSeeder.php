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
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $editor = User::where('email', 'editor@manusight.test')->first() 
            ?? (class_exists(\Spatie\Permission\Models\Role::class) ? User::role('editor')->first() : null);

        $dummyTerms = <<<HTML
<p><strong>1. Originality:</strong> This is a sample submission agreement for demonstration and testing purposes.</p>
<p><strong>2. Ethics:</strong> All manuscripts must comply with basic academic research integrity guidelines.</p>
<p><strong>3. Open Access:</strong> Sample articles are licensed under CC-BY for testing workflows.</p>
HTML;

        $dummyGuidelines = <<<HTML
<p><strong>Review Guidelines (Demo):</strong></p>
<ul>
    <li>Evaluate manuscript originality, methodology, and relevance.</li>
    <li>Provide constructive feedback for testing review submission forms.</li>
    <li>Maintain confidentiality during the testing cycle.</li>
</ul>
HTML;

        $journal = Journal::updateOrCreate(
            ['id' => 1],
            [
                'title'                          => 'Sample Multidisciplinary Research Journal',
                'abbreviation'                   => 'SMRJ',
                'acronym'                        => 'SMRJ',
                'description'                    => 'A sample multidisciplinary journal created for development, UI validation, and demonstration purposes.',
                'ref_prefix'                     => 'DEMO',
                'doi_prefix'                     => '10.12345/demo',
                'doi_year'                       => 2026,
                'doi_start_number'               => 1,
                'is_active'                      => true,
                'terms_and_publication_agreement'=> $dummyTerms,
                'reviewer_guidelines'            => $dummyGuidelines,
            ]
        );

        if (class_exists(SubjectArea::class) && Schema::hasTable('subject_areas')) {
            $subjectAreaIds = SubjectArea::pluck('id')->all();
            if (!empty($subjectAreaIds) && method_exists($journal, 'subjectAreas')) {
                $journal->subjectAreas()->sync($subjectAreaIds);
            }
        }

        if (Schema::hasTable('journal_staff')) {
            if ($editor) {
                DB::table('journal_staff')->updateOrInsert(
                    ['journal_id' => $journal->id, 'user_id' => $editor->id, 'role' => 'editor'],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }

            $reviewers = class_exists(\Spatie\Permission\Models\Role::class) 
                ? User::role('reviewer')->get() 
                : collect();

            foreach ($reviewers as $rev) {
                DB::table('journal_staff')->updateOrInsert(
                    ['journal_id' => $journal->id, 'user_id' => $rev->id, 'role' => 'reviewer'],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }
}