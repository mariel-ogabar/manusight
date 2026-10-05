<?php

namespace Database\Seeders;

use App\Models\EditorialFeedback;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\ManuscriptAnnotation;
use App\Models\ManuscriptFile;
use App\Models\ManuscriptIssue;
use App\Models\Review;
use App\Models\SubjectArea;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Seeds one manuscript per workflow stage/condition so every role's
 * dashboard and per-manuscript stage view has real data to click into
 * without manually submitting a manuscript and stepping it through by hand.
 *
 * All demo logins use the password: Demo1234!
 */
class WorkflowDemoSeeder extends Seeder
{
    private int $refSeq = 1;

    private Journal $journal;
    private User $eic;
    private User $author;
    private User $editor;
    private User $reviewer1;
    private User $reviewer2;
    private User $reviewer3;
    private User $twgCoordinator;
    private User $twgCopyeditor;
    private User $twgTypesetter;

    public function run(): void
    {
        // 1. Siguraduhing may journal
        $this->journal = Journal::where('abbreviation', 'ARJIT')->first()
            ?? Journal::where('abbreviation', 'SMRJ')->first()
            ?? Journal::first()
            ?? Journal::create([
                'title'        => 'Asian Research Journal of Information Technology',
                'abbreviation' => 'ARJIT',
                'acronym'      => 'ARJIT',
                'ref_prefix'   => 'ARJIT',
                'doi_prefix'   => '10.12345/arjit',
                'doi_year'     => 2026,
                'is_active'    => true,
            ]);

        // 2. Awtomatikong likhain ang 10 kinakailangang accounts kung wala pa sila
        $requiredUsers = [
            'eic@manusight.test' => [
                'name' => 'Editor in Chief', 'first_name' => 'EIC', 'last_name' => 'User', 'role' => 'eic',
            ],
            'author@manusight.test' => [
                'name' => 'Andres Cruz', 'first_name' => 'Andres', 'last_name' => 'Cruz', 'role' => 'author',
            ],
            'editor@manusight.test' => [
                'name' => 'Section Editor', 'first_name' => 'Section', 'last_name' => 'Editor', 'role' => 'editor',
            ],
            'reviewer1@manusight.test' => [
                'name' => 'Dr. Ramon Santos', 'first_name' => 'Ramon', 'last_name' => 'Santos', 'role' => 'reviewer',
            ],
            'reviewer2@manusight.test' => [
                'name' => 'Dr. Elena Ramos', 'first_name' => 'Elena', 'last_name' => 'Ramos', 'role' => 'reviewer',
            ],
            'reviewer3@manusight.test' => [
                'name' => 'Dr. Aris Ramos', 'first_name' => 'Aris', 'last_name' => 'Ramos', 'role' => 'reviewer',
            ],
            'twgcoordinator@manusight.test' => [
                'name' => 'TWG Coordinator', 'first_name' => 'TWG', 'last_name' => 'Coordinator', 'role' => 'twg_coordinator',
            ],
            'twgcopyeditor@manusight.test' => [
                'name' => 'TWG Copyeditor', 'first_name' => 'TWG', 'last_name' => 'Copyeditor', 'role' => 'twg_member',
            ],
            'twgtypesetter@manusight.test' => [
                'name' => 'TWG Typesetter', 'first_name' => 'TWG', 'last_name' => 'Typesetter', 'role' => 'twg_member',
            ],
        ];

        foreach ($requiredUsers as $email => $uData) {
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'first_name'        => $uData['first_name'],
                    'last_name'         => $uData['last_name'],
                    'password'          => Hash::make('Demo1234!'),
                    'email_verified_at' => now(),
                ]
            );

            if (class_exists(Role::class)) {
                Role::firstOrCreate(['name' => $uData['role'], 'guard_name' => 'web']);
                $user->syncRoles([$uData['role']]);
            }

            if (Schema::hasTable('journal_staff')) {
                \Illuminate\Support\Facades\DB::table('journal_staff')->updateOrInsert(
                    ['journal_id' => $this->journal->id, 'user_id' => $user->id],
                    ['role' => $uData['role'], 'updated_at' => now()]
                );
            }
        }

        $this->eic = User::where('email', 'eic@manusight.test')->firstOrFail();
        $this->author = User::where('email', 'author@manusight.test')->firstOrFail();
        $this->editor = User::where('email', 'editor@manusight.test')->firstOrFail();
        $this->reviewer1 = User::where('email', 'reviewer1@manusight.test')->firstOrFail();
        $this->reviewer2 = User::where('email', 'reviewer2@manusight.test')->firstOrFail();
        $this->reviewer3 = User::where('email', 'reviewer3@manusight.test')->firstOrFail();
        $this->twgCoordinator = User::where('email', 'twgcoordinator@manusight.test')->firstOrFail();
        $this->twgCopyeditor = User::where('email', 'twgcopyeditor@manusight.test')->firstOrFail();
        $this->twgTypesetter = User::where('email', 'twgtypesetter@manusight.test')->firstOrFail();

        // The EIC dashboard, timeline permissions and alerts all key off journals.eic_id / twg_coordinator_id,
        // not the journal_staff roster. Without these the demo EIC cannot see or schedule the demo manuscripts.
        $this->journal->forceFill(['eic_id' => $this->eic->id, 'twg_coordinator_id' => $this->twgCoordinator->id])->save();

        // Re-running db:seed on a database that already has the demo manuscripts used to crash on the
        // unique reference_no and stop every seeder after this one. Skip instead.
        $prefix = $this->journal->ref_prefix ?? 'ARJIT';
        $year   = $this->journal->ref_year ?? $this->journal->doi_year ?? 2026;
        $digits = (int) ($this->journal->ref_digits ?? 3);
        $first  = "{$prefix}-{$year}-" . str_pad('1', $digits, '0', STR_PAD_LEFT);
        if (Manuscript::where('reference_no', $first)->exists()) {
            $this->command?->warn('WorkflowDemoSeeder: demo manuscripts already exist, skipping. Use migrate:fresh --seed for a clean reseed.');
            return;
        }

        // 3. Patakbuhin ang 19 stages
        $this->stage01SubmittedAwaitingInitialAssessment();
        $this->stage02InitialAssessmentApproved();
        $this->stage03RevisionRequested();
        $this->stage04EditorAssignmentPending();
        $this->stage05ReviewerAssignmentPending();
        $this->stage06PeerReviewInProgress();
        $this->stage07PeerReviewCompleted();
        $this->stage08EditorRecommendationSubmitted();
        $this->stage09FinalDecisionRejected();
        $this->stage10TwgEndorsementPending();
        $this->stage11TwgRoleAssignmentPending();
        $this->stage12CopyeditingReview();
        $this->stage13TypesettingReview();
        $this->stage14FinalProofGeneration();
        $this->stage15ReadyForPublication();
        $this->stage16Published();
        $this->stage17RevisionFilesAwaitingEditor();
        $this->stage18SecondRoundPeerReviewInProgress();
        $this->stage19TwgSentBackThenReAccepted();

        $this->command?->info('WorkflowDemoSeeder: seeded ' . ($this->refSeq - 1) . ' manuscripts across every stage.');
    }

    // ------------------------------------------------------------------
    // Stage 1 - fresh submission, EIC has not touched it yet
    // ------------------------------------------------------------------
    private function stage01SubmittedAwaitingInitialAssessment(): void
    {
        $this->baseManuscript(
            'Machine Learning Approaches for Early Crop Disease Detection',
            'This study explores convolutional neural network architectures for detecting crop diseases from leaf imagery in low-resource farming contexts.',
            ['machine learning', 'agriculture', 'image classification'],
            'initial_assessment',
            'Science and Technology'
        );
    }

    // ------------------------------------------------------------------
    // Stage 2 - EIC approved initial assessment, author must confirm agreement
    // ------------------------------------------------------------------
    private function stage02InitialAssessmentApproved(): void
    {
        $manuscript = $this->baseManuscript(
            'A Requirements Engineering Framework for Academic Publishing Systems',
            'We propose a structured requirements engineering approach tailored to multi-role academic manuscript management platforms.',
            ['software engineering', 'requirements engineering'],
            'initial_assessment',
            'Engineering'
        );

        $this->selectManuscriptFile($manuscript);

        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve',
            'Well-scoped and within journal aims. Approved to proceed.');
    }

    // ------------------------------------------------------------------
    // Stage 3 - EIC sent it back for revision, author must re-upload files
    // ------------------------------------------------------------------
    private function stage03RevisionRequested(): void
    {
        $manuscript = $this->baseManuscript(
            'Load Balancing Strategies for Multi-VLAN Enterprise Networks',
            'This paper evaluates static and dynamic load balancing strategies across segmented VLAN topologies in enterprise network design.',
            ['networking', 'load balancing', 'VLAN'],
            'initial_assessment',
            'Engineering'
        );

        $this->feedback($manuscript, $this->eic, 'eic', null, 'revision',
            'Please clarify the methodology section and address reviewer concerns on topology scale before resubmission.',
            now()->addDays(14)->toDateString());
    }

    // ------------------------------------------------------------------
    // Stage 4 - author agreed to terms, EIC must assign a Section Editor
    // ------------------------------------------------------------------
    private function stage04EditorAssignmentPending(): void
    {
        $manuscript = $this->baseManuscript(
            'Cosine Similarity Based Reviewer Recommendation for Editorial Systems',
            'A rule-based reviewer recommendation approach combining expertise matching, availability, and workload capacity via weighted cosine similarity scoring.',
            ['recommender systems', 'cosine similarity', 'editorial workflow'],
            'peer_review',
            'Science and Technology'
        );

        $this->selectManuscriptFile($manuscript);

        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve',
            'Initial assessment approved.');
    }

    // ------------------------------------------------------------------
    // Stage 5 - editor assigned, editor must invite reviewers
    // ------------------------------------------------------------------
    private function stage05ReviewerAssignmentPending(): void
    {
        $manuscript = $this->baseManuscript(
            'Random Forest Regression for Editorial Timeline Estimation',
            'We apply Random Forest Regression to historical editorial stage durations to predict expected turnaround time for incoming manuscripts.',
            ['random forest', 'regression', 'timeline estimation'],
            'peer_review',
            'Science and Technology'
        );

        $this->selectManuscriptFile($manuscript);
        $manuscript->update(['assigned_editor_id' => $this->editor->id]);

        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve', 'Initial assessment approved.');
    }

    // ------------------------------------------------------------------
    // Stage 6 - reviewers invited, mixed response states, one draft review
    // ------------------------------------------------------------------
    private function stage06PeerReviewInProgress(): void
    {
        $manuscript = $this->baseManuscript(
            'A Two-Column Layout Pattern for Multi-Stage Editorial Workflow Views',
            'This paper documents a reusable Blade view layout pattern for presenting per-manuscript, multi-stage editorial workflows consistently across roles.',
            ['user interface design', 'editorial workflow', 'web development'],
            'peer_review',
            'Science and Technology'
        );

        $this->selectManuscriptFile($manuscript);
        $manuscript->update(['assigned_editor_id' => $this->editor->id]);
        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve', 'Initial assessment approved.');

        if (method_exists($manuscript, 'reviewers')) {
            $manuscript->reviewers()->sync([
                $this->reviewer1->id => [
                    'status' => 'invited',
                    'review_type' => 'Double Blind Review',
                    'date_invited' => now()->subDays(2),
                    'response_due_date' => now()->addDays(3)->toDateString(),
                    'review_due_date' => now()->addDays(17)->toDateString(),
                ],
                $this->reviewer2->id => [
                    'status' => 'in_progress',
                    'review_type' => 'Double Blind Review',
                    'date_invited' => now()->subDays(5),
                    'response_due_date' => now()->addDays(3)->toDateString(),
                    'review_due_date' => now()->addDays(17)->toDateString(),
                    'response_date' => now()->subDays(4)->toDateString(),
                ],
            ]);
        }

        Review::create([
            'manuscript_id' => $manuscript->id,
            'reviewer_id' => $this->reviewer2->id,
            'comments_to_editor' => 'Draft in progress - methodology section still under review.',
            'comments_to_author_and_editor' => null,
            'recommendation' => null,
            'is_submitted' => false,
        ]);
    }

    // ------------------------------------------------------------------
    // Stage 7 - both reviews submitted, editor must write a recommendation
    // ------------------------------------------------------------------
    private function stage07PeerReviewCompleted(): void
    {
        $manuscript = $this->baseManuscript(
            'Scoping TWG Endorsement Inputs and Outputs Within the EIC Workflow',
            'We define the required inputs and outputs for the TWG Endorsement stage of the editorial workflow, including handoff conditions to production.',
            ['editorial workflow', 'systems analysis'],
            'peer_review',
            'Business, Management & Accountancy'
        );

        $this->selectManuscriptFile($manuscript);
        $manuscript->update(['assigned_editor_id' => $this->editor->id]);
        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve', 'Initial assessment approved.');

        if (method_exists($manuscript, 'reviewers')) {
            $manuscript->reviewers()->sync([
                $this->reviewer1->id => [
                    'status' => 'review_submitted',
                    'review_type' => 'Double Blind Review',
                    'date_invited' => now()->subDays(20),
                    'response_due_date' => now()->subDays(15)->toDateString(),
                    'review_due_date' => now()->subDays(1)->toDateString(),
                    'response_date' => now()->subDays(19)->toDateString(),
                    'completed_at' => now()->subDays(2),
                ],
                $this->reviewer2->id => [
                    'status' => 'review_submitted',
                    'review_type' => 'Double Blind Review',
                    'date_invited' => now()->subDays(20),
                    'response_due_date' => now()->subDays(15)->toDateString(),
                    'review_due_date' => now()->subDays(1)->toDateString(),
                    'response_date' => now()->subDays(18)->toDateString(),
                    'completed_at' => now()->subDays(1),
                ],
            ]);
        }

        $review1 = Review::create([
            'manuscript_id' => $manuscript->id,
            'reviewer_id' => $this->reviewer1->id,
            'comments_to_editor' => 'Solid contribution, scope is well defined and matches current production stage handling.',
            'comments_to_author_and_editor' => 'Consider adding a sequence diagram for the endorsement handoff.',
            'recommendation' => 'minor_revision',
            'is_submitted' => true,
        ]);

        $attachment = $this->storeDummyFile('reviewer-attachments', 'Reviewer 1 Annotated Copy', $manuscript->title, $manuscript->reference_no);
        if (method_exists($review1, 'attachments')) {
            $review1->attachments()->create($attachment);
        }

        Review::create([
            'manuscript_id' => $manuscript->id,
            'reviewer_id' => $this->reviewer2->id,
            'comments_to_editor' => 'Clear and directly usable by the development team.',
            'comments_to_author_and_editor' => 'No major concerns.',
            'recommendation' => 'accept',
            'is_submitted' => true,
        ]);
    }

    // ------------------------------------------------------------------
    // Stage 8 - editor submitted a recommendation, EIC must make the final call
    // ------------------------------------------------------------------
    private function stage08EditorRecommendationSubmitted(): void
    {
        $manuscript = $this->baseManuscript(
            'Role-Based Dashboards for Copyeditor and Typesetter Sub-Roles',
            'We describe a role-scoped dashboard design granting Copyeditor and Typesetter sub-roles visibility limited to their assigned production stage.',
            ['access control', 'dashboard design', 'production workflow'],
            'peer_review',
            'Business, Management & Accountancy'
        );

        $this->selectManuscriptFile($manuscript);
        $manuscript->update(['assigned_editor_id' => $this->editor->id]);
        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve', 'Initial assessment approved.');

        if (method_exists($manuscript, 'reviewers')) {
            $manuscript->reviewers()->sync([
                $this->reviewer3->id => [
                    'status' => 'review_submitted',
                    'review_type' => 'Single Blind Review',
                    'date_invited' => now()->subDays(25),
                    'response_due_date' => now()->subDays(20)->toDateString(),
                    'review_due_date' => now()->subDays(5)->toDateString(),
                    'response_date' => now()->subDays(24)->toDateString(),
                    'completed_at' => now()->subDays(6),
                ],
            ]);
        }

        Review::create([
            'manuscript_id' => $manuscript->id,
            'reviewer_id' => $this->reviewer3->id,
            'comments_to_editor' => 'Recommend acceptance, the access boundaries are clearly justified.',
            'comments_to_author_and_editor' => 'Great work overall.',
            'recommendation' => 'accept',
            'is_submitted' => true,
        ]);

        EditorialFeedback::create([
            'manuscript_id' => $manuscript->id,
            'user_id' => $this->editor->id,
            'role_type' => 'editor',
            'stage' => 'editor_recommendation',
            'recommendation' => 'accept',
            'remarks' => 'Reviewer feedback is positive across the board. Recommending acceptance to the EIC.',
        ]);
    }

    // ------------------------------------------------------------------
    // Stage 9 - EIC rejected at final decision
    // ------------------------------------------------------------------
    private function stage09FinalDecisionRejected(): void
    {
        $manuscript = $this->baseManuscript(
            'A Comparative Study of Single Role_id vs Spatie Permission Architectures',
            'We compare a single role_id column model against a full permissions-and-roles package for multi-actor academic publishing platforms.',
            ['access control', 'software architecture'],
            'final_editorial_decision',
            'Engineering'
        );

        $this->selectManuscriptFile($manuscript);
        $manuscript->update(['assigned_editor_id' => $this->editor->id]);

        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve', 'Initial assessment approved.');

        if (method_exists($manuscript, 'reviewers')) {
            $manuscript->reviewers()->sync([
                $this->reviewer1->id => [
                    'status' => 'review_submitted',
                    'review_type' => 'Double Blind Review',
                    'date_invited' => now()->subDays(30),
                    'response_due_date' => now()->subDays(25)->toDateString(),
                    'review_due_date' => now()->subDays(10)->toDateString(),
                    'response_date' => now()->subDays(29)->toDateString(),
                    'completed_at' => now()->subDays(11),
                ],
            ]);
        }

        Review::create([
            'manuscript_id' => $manuscript->id,
            'reviewer_id' => $this->reviewer1->id,
            'comments_to_editor' => 'Scope overlaps too heavily with prior published work in this domain.',
            'comments_to_author_and_editor' => 'Not sufficiently novel for this journal.',
            'recommendation' => 'decline',
            'is_submitted' => true,
        ]);

        EditorialFeedback::create([
            'manuscript_id' => $manuscript->id,
            'user_id' => $this->editor->id,
            'role_type' => 'editor',
            'stage' => 'editor_recommendation',
            'recommendation' => 'decline',
            'remarks' => 'Agreeing with reviewer - insufficient novelty.',
        ]);

        EditorialFeedback::create([
            'manuscript_id' => $manuscript->id,
            'user_id' => $this->eic->id,
            'role_type' => 'eic',
            'stage' => 'final_editorial_decision',
            'recommendation' => 'reject',
            'remarks' => 'Final decision: rejected based on reviewer and editor consensus.',
        ]);
    }

    // ------------------------------------------------------------------
    // Stage 10 - accepted at Final Editorial Decision, awaiting TWG endorsement
    // ------------------------------------------------------------------
    private function stage10TwgEndorsementPending(): void
    {
        $manuscript = $this->baseManuscript(
            'Static Routing and HSRP Failover for Multi-Building Campus Networks',
            'We present a static routing and HSRP-based failover design validated in a multi-VLAN, multi-building campus network simulation.',
            ['HSRP', 'static routing', 'network design'],
            'twg_endorsement',
            'Engineering'
        );

        $this->selectManuscriptFile($manuscript);
        $manuscript->update(['assigned_editor_id' => $this->editor->id]);

        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve', 'Initial assessment approved.');

        if (method_exists($manuscript, 'reviewers')) {
            $manuscript->reviewers()->sync([
                $this->reviewer3->id => [
                    'status' => 'review_submitted',
                    'review_type' => 'Single Blind Review',
                    'date_invited' => now()->subDays(35),
                    'response_due_date' => now()->subDays(30)->toDateString(),
                    'review_due_date' => now()->subDays(15)->toDateString(),
                    'response_date' => now()->subDays(34)->toDateString(),
                    'completed_at' => now()->subDays(16),
                ],
            ]);
        }

        Review::create([
            'manuscript_id' => $manuscript->id,
            'reviewer_id' => $this->reviewer3->id,
            'comments_to_editor' => 'Solid failover validation, recommend acceptance.',
            'comments_to_author_and_editor' => 'Well tested.',
            'recommendation' => 'accept',
            'is_submitted' => true,
        ]);

        EditorialFeedback::create([
            'manuscript_id' => $manuscript->id,
            'user_id' => $this->editor->id,
            'role_type' => 'editor',
            'stage' => 'editor_recommendation',
            'recommendation' => 'accept',
            'remarks' => 'Recommend acceptance.',
        ]);

        EditorialFeedback::create([
            'manuscript_id' => $manuscript->id,
            'user_id' => $this->eic->id,
            'role_type' => 'eic',
            'stage' => 'final_editorial_decision',
            'recommendation' => 'accept',
            'remarks' => 'Accepted for production.',
        ]);
    }

    // ------------------------------------------------------------------
    // Stage 11 - endorsed to TWG, coordinator must assign copyeditor/typesetter
    // ------------------------------------------------------------------
    private function stage11TwgRoleAssignmentPending(): void
    {
        $manuscript = $this->acceptedProductionManuscript(
            'Scraping and Normalizing Manuscript Data from Live OJS Installations',
            'This paper describes a scraping and normalization pipeline for collecting historical manuscript stage-duration data from live OJS installations to seed a timeline-estimation dataset.',
            ['data collection', 'OJS', 'ETL'],
            'Science and Technology'
        );

        $this->feedback($manuscript, $this->eic, 'twg', null, 'endorse',
            'Endorsed - ready for TWG production handling.');
    }

    // ------------------------------------------------------------------
    // Stage 12 - roles assigned, copyeditor must submit copyediting review
    // ------------------------------------------------------------------
    private function stage12CopyeditingReview(): void
    {
        $manuscript = $this->acceptedProductionManuscript(
            'Weighted Scoring for Reviewer Expertise, Availability, and Workload',
            'We detail a weighted scoring formula (Expertise 50%, Availability 30%, Workload Capacity 20%) used to rank candidate reviewers for a given manuscript.',
            ['reviewer recommendation', 'weighted scoring'],
            'Business, Management & Accountancy'
        );

        $this->feedback($manuscript, $this->eic, 'twg', null, 'endorse', 'Endorsed for production.');

        $manuscript->update([
            'assigned_copyeditor_id' => $this->twgCopyeditor->id,
            'assigned_typesetter_id' => $this->twgTypesetter->id,
            'production_stage' => 'copyediting_review',
            'copyediting_substage' => 'in_review',
        ]);

        if (class_exists(ManuscriptIssue::class) && Schema::hasTable('manuscript_issues')) {
            ManuscriptIssue::create([
                'manuscript_id' => $manuscript->id,
                'raised_by' => $this->twgCopyeditor->id,
                'stage' => 'copyediting_review',
                'title' => 'Inconsistent citation style in Section 3',
                'description' => 'Mixed APA and IEEE citation formats found in the methodology section - needs author clarification before copyediting can proceed.',
                'priority' => 'medium',
                'status' => 'open',
            ]);
        }
    }

    // ------------------------------------------------------------------
    // Stage 13 - copyediting approved, typesetter must submit layout review
    // ------------------------------------------------------------------
    private function stage13TypesettingReview(): void
    {
        $manuscript = $this->acceptedProductionManuscript(
            'Rasterizing Manuscript Pages for In-Browser Annotation',
            'This paper covers a page-rasterization approach enabling positional, rectangle-based annotation of manuscript PDFs directly in the browser.',
            ['PDF rendering', 'annotation', 'browser tooling'],
            'Science and Technology'
        );

        $this->feedback($manuscript, $this->eic, 'twg', null, 'endorse', 'Endorsed for production.');

        $manuscript->update([
            'assigned_copyeditor_id' => $this->twgCopyeditor->id,
            'assigned_typesetter_id' => $this->twgTypesetter->id,
            'production_stage' => 'typesetting_layout_review',
            'copyediting_substage' => 'completed',
        ]);

        $this->feedback($manuscript, $this->twgCopyeditor, 'twg', 'copyediting_review', 'approve',
            'Copyediting complete - grammar, citation style, and formatting normalized.');
    }

    // ------------------------------------------------------------------
    // Stage 14 - typesetting approved, TWG must generate the final proof
    // ------------------------------------------------------------------
    private function stage14FinalProofGeneration(): void
    {
        $manuscript = $this->acceptedProductionManuscript(
            'Azure DevOps Boards Configuration for a Three-Layer Capstone Monorepo',
            'We document a Scrum-template Azure DevOps Boards and Repos setup for a monorepo spanning frontend, backend, and ML microservice layers.',
            ['Azure DevOps', 'monorepo', 'Scrum'],
            'Engineering'
        );

        $this->feedback($manuscript, $this->eic, 'twg', null, 'endorse', 'Endorsed for production.');

        $manuscript->update([
            'assigned_copyeditor_id' => $this->twgCopyeditor->id,
            'assigned_typesetter_id' => $this->twgTypesetter->id,
            'production_stage' => 'final_proof_generation',
            'copyediting_substage' => 'completed',
        ]);

        $this->feedback($manuscript, $this->twgCopyeditor, 'twg', 'copyediting_review', 'approve', 'Copyediting complete.');
        $this->feedback($manuscript, $this->twgTypesetter, 'twg', 'typesetting_layout_review', 'approve', 'Layout finalized, matches journal template.');
    }

    // ------------------------------------------------------------------
    // Stage 15 - final proof generated, ready for publication
    // ------------------------------------------------------------------
    private function stage15ReadyForPublication(): void
    {
        $manuscript = $this->acceptedProductionManuscript(
            'UML Use Case and Activity Diagrams for a Seven-Actor Manuscript Lifecycle',
            'We present a full UML use case and activity diagram set covering Author, EIC, Editor, Reviewer, TWG, Admin, and System actors across the manuscript lifecycle.',
            ['UML', 'systems design', 'software modeling'],
            'Engineering'
        );

        $this->feedback($manuscript, $this->eic, 'twg', null, 'endorse', 'Endorsed for production.');

        $manuscript->update([
            'assigned_copyeditor_id' => $this->twgCopyeditor->id,
            'assigned_typesetter_id' => $this->twgTypesetter->id,
            'production_stage' => 'ready_for_publication',
            'copyediting_substage' => 'completed',
        ]);

        $this->feedback($manuscript, $this->twgCopyeditor, 'twg', 'copyediting_review', 'approve', 'Copyediting complete.');
        $this->feedback($manuscript, $this->twgTypesetter, 'twg', 'typesetting_layout_review', 'approve', 'Layout finalized.');

        $proof = $this->storeDummyFile('manuscripts/proofs', $manuscript->title . ' - Final Proof', $manuscript->title, $manuscript->reference_no);
        $manuscript->files()->create(array_merge($proof, [
            'file_type' => 'final_proof',
            'version' => 1,
        ]));
    }

    // ------------------------------------------------------------------
    // Stage 16 - published
    // ------------------------------------------------------------------
    private function stage16Published(): void
    {
        $manuscript = $this->acceptedProductionManuscript(
            'Digital Health Records and Teleconsultation Adoption in Rural Health Units',
            'We assess provider readiness and operational infrastructure barriers in rural clinical telemedicine adoption.',
            ['telemedicine', 'digital health', 'health informatics'],
            'Nursing & Health Sciences'
        );

        $this->feedback($manuscript, $this->eic, 'twg', null, 'endorse', 'Endorsed for production.');

        $manuscript->update([
            'assigned_copyeditor_id' => $this->twgCopyeditor->id,
            'assigned_typesetter_id' => $this->twgTypesetter->id,
            'production_stage' => 'ready_for_publication',
            'copyediting_substage' => 'completed',
            'stage' => 'publication',
            'doi' => '10.5555/manusight.2026.01.001',
            'starting_page' => 1,
            'ending_page' => 12,
            'published_at' => now()->subDays(5),
        ]);

        $proof = $this->storeDummyFile('manuscripts/proofs', $manuscript->title . ' - Final Proof', $manuscript->title, $manuscript->reference_no);
        $manuscript->files()->create(array_merge($proof, [
            'file_type' => 'final_proof',
            'version' => 1,
        ]));
    }

    // ------------------------------------------------------------------
    // Stage 17 - round 1 revision requested and the author has already re-uploaded
    // ------------------------------------------------------------------
    private function stage17RevisionFilesAwaitingEditor(): void
    {
        $manuscript = $this->baseManuscript(
            'Evaluating Blended Learning Pedagogies in Higher Technical Education',
            'A longitudinal analysis of student engagement and competency metrics in tertiary computing and engineering coursework.',
            ['blended learning', 'pedagogy', 'higher education'],
            'revision',
            'Education'
        );

        $originalFile = $manuscript->files()->where('file_type', 'manuscript')->first();
        if ($originalFile) {
            $originalFile->update(['is_selected' => false]);
        }

        $manuscript->update(['assigned_editor_id' => $this->editor->id]);

        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve', 'Initial assessment approved.');

        if (method_exists($manuscript, 'reviewers')) {
            $manuscript->reviewers()->sync([
                $this->reviewer1->id => [
                    'status' => 'review_submitted',
                    'review_type' => 'Double Blind Review',
                    'round' => 1,
                    'date_invited' => now()->subDays(18),
                    'response_due_date' => now()->subDays(13)->toDateString(),
                    'review_due_date' => now()->subDays(3)->toDateString(),
                    'response_date' => now()->subDays(17)->toDateString(),
                    'completed_at' => now()->subDays(4),
                ],
            ]);
        }

        Review::create([
            'manuscript_id' => $manuscript->id,
            'reviewer_id' => $this->reviewer1->id,
            'round' => 1,
            'comments_to_editor' => 'Pedagogical baseline comparison is missing key related work; scope is sound.',
            'comments_to_author_and_editor' => 'Please expand the related-work comparison and include sample sizes.',
            'recommendation' => 'major_revision',
            'is_submitted' => true,
        ]);

        if ($originalFile && class_exists(ManuscriptAnnotation::class) && Schema::hasTable('manuscript_annotations')) {
            $this->annotation(
                $manuscript,
                $originalFile,
                $this->reviewer1,
                'evaluating blended learning methodologies',
                'Please clarify the sample size and demographic profile in Table 1.',
                2
            );
        }

        $this->feedback($manuscript, $this->editor, 'editor', 'editor_recommendation', 'major_revision',
            'Agreeing with the reviewer - please have the author expand related work.', null, 1);

        $this->feedback($manuscript, $this->eic, 'eic', 'final_editorial_decision', 'major_revision',
            'Major revision required before this can proceed to a final decision.',
            now()->subDays(2)->toDateString(), 1);

        $revisedFile = $this->storeDummyDocxFile(
            'manuscripts',
            $manuscript->title . ' - Manuscript (Revised)',
            $manuscript->title,
            $manuscript->reference_no
        );
        $manuscript->files()->create(array_merge($revisedFile, [
            'file_type' => 'manuscript',
            'version' => 2,
            'is_selected' => true,
            'round_assigned' => 1,
        ]));
    }

    // ------------------------------------------------------------------
    // Stage 18 - Round 2 of peer review in progress
    // ------------------------------------------------------------------
    private function stage18SecondRoundPeerReviewInProgress(): void
    {
        $manuscript = $this->baseManuscript(
            'Philosophical Perspectives on Digital Authorship in Southeast Asian Contemporary Art',
            'This paper examines evolving copyright, creative agency, and authorship attribution within regional digital art practices.',
            ['digital art', 'authorship', 'cultural studies'],
            'peer_review',
            'Social Sciences & Humanities'
        );
        $manuscript->update([
            'assigned_editor_id' => $this->editor->id,
            'current_round' => 2,
        ]);

        $originalFile = $manuscript->files()->where('file_type', 'manuscript')->first();
        if ($originalFile) {
            $originalFile->update(['is_selected' => false]);
        }

        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve', 'Initial assessment approved.');

        if (method_exists($manuscript, 'reviewers')) {
            $manuscript->reviewers()->sync([
                $this->reviewer2->id => [
                    'status' => 'review_submitted',
                    'review_type' => 'Double Blind Review',
                    'round' => 1,
                    'date_invited' => now()->subDays(25),
                    'response_due_date' => now()->subDays(20)->toDateString(),
                    'review_due_date' => now()->subDays(10)->toDateString(),
                    'response_date' => now()->subDays(24)->toDateString(),
                    'completed_at' => now()->subDays(11),
                ],
            ]);
        }

        Review::create([
            'manuscript_id' => $manuscript->id,
            'reviewer_id' => $this->reviewer2->id,
            'round' => 1,
            'comments_to_editor' => 'Historical context needs expansion.',
            'comments_to_author_and_editor' => 'Please validate against additional regional case studies.',
            'recommendation' => 'major_revision',
            'is_submitted' => true,
        ]);

        $this->feedback($manuscript, $this->editor, 'editor', 'editor_recommendation', 'major_revision',
            'Recommend major revision.', null, 1);

        $this->feedback($manuscript, $this->eic, 'eic', 'final_editorial_decision', 'major_revision',
            'Major revision required.', now()->subDays(9)->toDateString(), 1);

        $round1RevisedFile = $this->storeDummyDocxFile(
            'manuscripts',
            $manuscript->title . ' - Manuscript (Revised)',
            $manuscript->title,
            $manuscript->reference_no
        );
        $round1FileModel = $manuscript->files()->create(array_merge($round1RevisedFile, [
            'file_type' => 'manuscript',
            'version' => 2,
            'is_selected' => false,
            'round_assigned' => 1,
        ]));

        $round2File = $round1FileModel->replicate();
        $round2File->round_assigned = 2;
        $round2File->is_selected = true;
        $round2File->save();

        $this->feedback($manuscript, $this->editor, 'editor', 'reviewer_assignment', 'new_round_started',
            'Editor initiated Review Round 2 after revisions.', null, 2);

        if (method_exists($manuscript, 'reviewers')) {
            $manuscript->reviewers()->attach($this->reviewer2->id, [
                'status' => 'invited',
                'review_type' => 'Double Blind Review',
                'round' => 2,
                'date_invited' => now()->subDays(3),
                'response_due_date' => now()->addDays(2)->toDateString(),
                'review_due_date' => now()->addDays(16)->toDateString(),
            ]);
        }
    }

    // ------------------------------------------------------------------
    // Stage 19 - TWG Sent Back then Re-Accepted
    // ------------------------------------------------------------------
    private function stage19TwgSentBackThenReAccepted(): void
    {
        $manuscript = $this->baseManuscript(
            'Duplicate-Submission Detection Using TF-IDF Similarity Thresholds',
            'We evaluate TF-IDF cosine similarity thresholds for flagging likely duplicate or near-duplicate manuscript submissions prior to editorial assignment.',
            ['duplicate detection', 'TF-IDF', 'text similarity'],
            'twg_endorsement',
            'Science and Technology'
        );

        $this->selectManuscriptFile($manuscript);
        $manuscript->update(['assigned_editor_id' => $this->editor->id]);

        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve', 'Initial assessment approved.');
        $this->feedback($manuscript, $this->editor, 'editor', 'editor_recommendation', 'accept', 'Recommend acceptance.', null, 1);
        $this->feedback($manuscript, $this->eic, 'eic', 'final_editorial_decision', 'accept', 'Accepted for production.', null, 1);
        $this->feedback($manuscript, $this->eic, 'twg', 'twg_endorsement', 'not_endorse',
            'Please confirm the co-author affiliations before this goes to production.');
        $this->feedback($manuscript, $this->eic, 'eic', 'final_editorial_decision', 'accept',
            'Co-author affiliations confirmed with the author. Re-accepted for production.', null, 1);
    }

    // ==================================================================
    // Shared helpers
    // ==================================================================

    private function acceptedProductionManuscript(string $title, string $abstract, array $keywords, ?string $subjectAreaName = null): Manuscript
    {
        $manuscript = $this->baseManuscript($title, $abstract, $keywords, 'production', $subjectAreaName);
        $this->selectManuscriptFile($manuscript);
        $manuscript->update(['assigned_editor_id' => $this->editor->id]);

        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve', 'Initial assessment approved.');
        $this->feedback($manuscript, $this->editor, 'editor', 'editor_recommendation', 'accept', 'Recommend acceptance.');
        $this->feedback($manuscript, $this->eic, 'eic', 'final_editorial_decision', 'accept', 'Accepted for production.');

        return $manuscript;
    }

    private function baseManuscript(string $title, string $abstract, array $keywords, string $stage, ?string $subjectAreaName = null): Manuscript
    {
        $refNo = $this->nextReferenceNo();

        $subjectArea = null;
        if ($subjectAreaName) {
            $subjectArea = SubjectArea::where('name', $subjectAreaName)->first();
        }
        if (!$subjectArea) {
            $subjectArea = SubjectArea::inRandomOrder()->first();
        }

        $manuscript = Manuscript::create([
            'user_id' => $this->author->id,
            'journal_id' => $this->journal->id,
            'subject_area_id' => $subjectArea?->id,
            'reference_no' => $refNo,
            'title' => $title,
            'subtitle' => null,
            'abstract' => $abstract,
            'page_count' => random_int(8, 22),
            'stage' => $stage,
        ]);

        foreach ($keywords as $keyword) {
            if (method_exists($manuscript, 'keywords')) {
                $manuscript->keywords()->create(['keyword' => $keyword]);
            }
        }

        if (method_exists($manuscript, 'coAuthors')) {
            $manuscript->coAuthors()->create([
                'name' => 'Cristina Fernandez',
                'email' => 'cristina.fernandez@example.test',
                'affiliation' => 'Polytechnic University of the Philippines',
                'role' => 'Co-Author',
            ]);
        }

        // Lumilikha ng .DOCX at .PDF para mabuksan sa In-Browser Editor at Preview
        $mainFile = $this->storeDummyDocxFile('manuscripts', "{$title} - Manuscript", $title, $refNo);
        $manuscript->files()->create(array_merge($mainFile, [
            'file_type' => 'manuscript',
            'version' => 1,
            'is_selected' => true,
        ]));

        $coverLetter = $this->storeDummyFile('cover_letters', "{$title} - Cover Letter", $title, $refNo);
        $manuscript->files()->create(array_merge($coverLetter, [
            'file_type' => 'cover_letter',
            'version' => 1,
        ]));

        return $manuscript;
    }

    private function selectManuscriptFile(Manuscript $manuscript): void
    {
        $manuscript->files()->update(['is_selected' => false]);
        $manuscript->files()->where('file_type', 'manuscript')->update(['is_selected' => true]);
    }

    private function feedback(
        Manuscript $manuscript,
        User $user,
        string $roleType,
        ?string $stage,
        string $recommendation,
        ?string $remarks = null,
        ?string $deadline = null,
        ?int $round = null
    ): EditorialFeedback {
        return EditorialFeedback::create(array_filter([
            'manuscript_id' => $manuscript->id,
            'user_id' => $user->id,
            'role_type' => $roleType,
            'stage' => $stage,
            'remarks' => $remarks,
            'recommendation' => $recommendation,
            'deadline' => $deadline,
            'round' => $round,
        ], fn ($value) => $value !== null));
    }

    private function annotation(
        Manuscript $manuscript,
        ManuscriptFile $file,
        User $user,
        string $selectedText,
        string $comment,
        int $page = 1
    ): ManuscriptAnnotation {
        return ManuscriptAnnotation::create([
            'manuscript_id' => $manuscript->id,
            'manuscript_file_id' => $file->id,
            'user_id' => $user->id,
            'selected_text' => $selectedText,
            'comment' => $comment,
            'page_number' => $page,
            'rects' => [
                ['x' => 72, 'y' => 640, 'width' => 300, 'height' => 14],
            ],
            'x' => 72,
            'y' => 640,
            'width' => 300,
            'height' => 14,
        ]);
    }

    private function nextReferenceNo(): string
    {
        $prefix = $this->journal->ref_prefix ?? 'ARJIT';
        $year = $this->journal->ref_year ?? $this->journal->doi_year ?? 2026;
        $digits = $this->journal->ref_digits ?? 3;
        $number = str_pad((string) $this->refSeq++, (int)$digits, '0', STR_PAD_LEFT);

        return "{$prefix}-{$year}-{$number}";
    }

    /**
     * Creates both a valid .docx file for the inline editor AND a .pdf for previews.
     */
    private function storeDummyDocxFile(string $folder, string $label, string $title, string $refNo): array
    {
        $baseName = Str::slug($label) . '-' . Str::random(6);
        $docxPath = "{$folder}/{$baseName}.docx";
        $pdfPath = "{$folder}/{$baseName}.pdf";

        Storage::disk('public')->put($docxPath, $this->docxBytes($title, $refNo));
        Storage::disk('public')->put($pdfPath, $this->pdfBytes($title, $refNo));

        return [
            'file_path' => $docxPath,
            'pdf_preview_path' => $pdfPath,
            'original_name' => "{$label}.docx",
        ];
    }

    /**
     * Writes a minimal, valid single-page PDF to the public disk.
     */
    private function storeDummyFile(string $folder, string $label, string $title, string $refNo): array
    {
        $filename = Str::slug($label) . '-' . Str::random(6) . '.pdf';
        $path = "{$folder}/{$filename}";

        Storage::disk('public')->put($path, $this->pdfBytes($title, $refNo));

        return [
            'file_path' => $path,
            'pdf_preview_path' => $path,
            'original_name' => "{$label}.pdf",
        ];
    }

    /**
     * Generates a valid minimal Word (.docx) binary package.
     */
    private function docxBytes(string $title, string $refNo): string
    {
        $b64 = 'UEsDBBQAAAAIAPiFO115bjPX6AAAAK0BAAATAAAAW0NvbnRlbnRfVHlwZXNdLnhtbH1QyU7DMBD9FWuuKHHggBCK0wPLETiUDxjZk8SqN3nc0v49Tlt6QIXjzFv1+tXeO7GjzDYGBbdtB4KCjsaGScHn+rV5AMEFg0EXAyk4EMNq6NeHRCyqNrCCuZT0KCXrmTxyGxOFiowxeyz1zJNMqDc4kbzrunupYygUSlMWDxj6Zxpx64p42df3qUcmxyCeTsQlSwGm5KzGUnG5C+ZXSnNOaKvyyOHZJr6pBJBXExbk74Cz7r0Ok60h8YG5vKGvLPkVs5Em6q2vyvZ/mys94zhaTRf94pZy1MRcF/euvSAebfjpL49zD99QSwMEFAAAAAgA+IU7XZv9N+qtAAAAKQEAAAsAAABfcmVscy8ucmVsc43POw7CMAwG4KtE3mlaBoRQ0y4IqSsqB7ASN61oHkrCo7cnAwNFDIy2f3+W6/ZpZnanECdnBVRFCYysdGqyWsClP232wGJCq3B2lgQsFKFt6jPNmPJKHCcfWTZsFDCm5A+cRzmSwVg4TzZPBhcMplwGzT3KK2ri27Lc8fBpwNpknRIQOlUB6xdP/9huGCZJRydvhmz6ceIrkWUMmpKAhwuKq3e7yCzwpuarF5sXUEsDBBQAAAAIAPiFO11g33UOqQAAAOIAAAARAAAAd29yZC9kb2N1bWVudC54bWxFjjsOwjAQRK9iuScOFAhF+RRIdFTAAYy9JJHiXcvrEHJ77FDQvNFqpDdbdx83iTcEHgkbuS9KKQAN2RH7Rj7ul91JCo4arZ4IoZErsOzaeqksmdkBRpEEyNXSyCFGXynFZgCnuSAPmLoXBadjOkOvFgrWBzLAnPxuUoeyPCqnR5RZ+SS75vQZISO2V40zmzD6KG7a+QnEmTCm3VrlOjNs9Bt/CvV/r/0CUEsBAhQDFAAAAAgA+IU7XXluM9foAAAArQEAABMAAAAAAAAAAAAAAIABAAAAAFtDb250ZW50X1R5cGVzXS54bWxQSwECFAMUAAAACAD4hTtdm/036q0AAAApAQAACwAAAAAAAAAAAAAAgAEZAQAAX3JlbHMvLnJlbHNQSwECFAMUAAAACAD4hTtdYN91DqkAAADiAAAAEQAAAAAAAAAAAAAAgAHvAQAAd29yZC9kb2N1bWVudC54bWxQSwUGAAAAAAMAAwC5AAAAxwIAAAAA';

        return base64_decode($b64);
    }

    private function pdfBytes(string $title, string $refNo): string
    {
        $lines = [
            'MANUSIGHT Demo File (placeholder content)',
            Str::limit($title, 80),
            "Reference: {$refNo}",
            'Generated by WorkflowDemoSeeder.',
        ];

        $stream = "BT /F1 14 Tf 72 720 Td\n";
        foreach ($lines as $i => $line) {
            if ($i > 0) {
                $stream .= "0 -22 Td\n";
            }
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            $stream .= "({$escaped}) Tj\n";
        }
        $stream .= 'ET';

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            5 => "<< /Length " . strlen($stream) . " >>\nstream\n{$stream}\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $xrefStart = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= str_pad((string) $offset, 10, '0', STR_PAD_LEFT) . " 00000 n \n";
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefStart}\n%%EOF";

        return $pdf;
    }
}