<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\SubjectArea;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

class AuthorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $author = User::firstOrCreate(
            ['email' => 'author@manusight.test'],
            [
                'name'              => 'Andres Cruz',
                'password'          => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        if (class_exists(Role::class) && Role::where('name', 'author')->exists()) {
            $author->assignRole('author');
        }

        $journal = Journal::find(1) ?? Journal::first();
        $subjectArea = class_exists(SubjectArea::class) ? SubjectArea::first() : null;

        if (!$journal || !class_exists(Manuscript::class) || !Schema::hasTable('manuscripts')) {
            return;
        }

        $columns = Schema::getColumnListing('manuscripts');

        $submissions = [
            [
                'title'           => 'Predictive Modeling of Peer Review Turnaround Times Using Machine Learning',
                'subtitle'        => 'An Empirical Analysis of Academic Publishing Workflows in Hybrid Journals',
                'abstract'        => 'This study evaluates the performance of ensemble regression algorithms in forecasting manuscript turnaround times across multi-stage editorial workflows. Using calibrated historical workflow benchmarks from hybrid open-access journals, we analyze operational latency across initial assessment, peer review, and production stages.',
                'ai_statement'    => 'AI-assisted tools were utilized solely for basic grammar check and typographical polishing.',
                'acknowledgement' => 'The authors acknowledge PUP Manila and EduHeart Publishing for their research support.',
                'status_val'      => 'draft', // <--- DRAFT LANG (Hindi pa submitted/ipapasa)
                'pages'           => 12,
            ],
        ];

        // 4. I-save bilang DRAFT
        foreach ($submissions as $index => $item) {
            $data = [];

            // Reference Number
            if (in_array('reference_no', $columns)) {
                $data['reference_no'] = 'DRAFT-2026-000' . ($index + 1);
            }
            if (in_array('reference_code', $columns)) {
                $data['reference_code'] = 'DRAFT-2026-000' . ($index + 1);
            }

            // Status / Stage -> Naka 'draft' lamang
            foreach (['stage', 'status', 'current_stage', 'workflow_stage', 'state'] as $statusCol) {
                if (in_array($statusCol, $columns)) {
                    $data[$statusCol] = 'draft';
                    break;
                }
            }

            if (in_array('page_count', $columns)) {
                $data['page_count'] = $item['pages'];
            }
            if (in_array('title', $columns)) {
                $data['title'] = $item['title'];
            }
            if (in_array('subtitle', $columns)) {
                $data['subtitle'] = $item['subtitle'];
            }
            if (in_array('abstract', $columns)) {
                $data['abstract'] = $item['abstract'];
            }
            if (in_array('journal_id', $columns)) {
                $data['journal_id'] = $journal->id;
            }

            // Author ID
            if (in_array('user_id', $columns)) {
                $data['user_id'] = $author->id;
            } elseif (in_array('author_id', $columns)) {
                $data['author_id'] = $author->id;
            }

            // AI Declaration
            if (in_array('ai_declaration', $columns)) {
                $data['ai_declaration'] = $item['ai_statement'];
            } elseif (in_array('ai_declaration_statement', $columns)) {
                $data['ai_declaration_statement'] = $item['ai_statement'];
            }

            // Acknowledgement
            if (in_array('acknowledgement', $columns)) {
                $data['acknowledgement'] = $item['acknowledgement'];
            }

            // Subject Area
            if ($subjectArea && in_array('subject_area_id', $columns)) {
                $data['subject_area_id'] = $subjectArea->id;
            }

            Manuscript::updateOrCreate(
                ['title' => $item['title']],
                $data
            );
        }
    }
}