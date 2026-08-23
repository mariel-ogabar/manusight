<?php

namespace Database\Seeders;

use App\Models\EditorialFeedback;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\ManuscriptAnnotation;
use App\Models\ManuscriptFile;
use App\Models\ManuscriptIssue;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Seeds one manuscript per workflow stage/condition so every role's
 * dashboard and per-manuscript stage view has real data to click into
 * without manually submitting a manuscript and stepping it through by hand.
 *
 * Depends on DemoUsersSeeder and DemoJournalSeeder - it calls both itself.
 *
 * Run with:
 *   php artisan db:seed --class=Database\\Seeders\\WorkflowDemoSeeder
 *
 * All demo logins use the password: Demo1234!
 * (see DemoUsersSeeder for the full list of emails/roles)
 *
 * NOTE: manuscript/cover-letter/proof files are placeholder single-page
 * PDFs generated on the fly (see pdfBytes()) so previews render, not real
 * academic content.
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
        $this->call([
            DemoUsersSeeder::class,
            DemoJournalSeeder::class,
        ]);

        $this->journal = Journal::where('abbreviation', DemoJournalSeeder::ABBREVIATION)->firstOrFail();
        $this->eic = User::where('email', 'eic@manusight.test')->firstOrFail();
        $this->author = User::where('email', 'author@manusight.test')->firstOrFail();
        $this->editor = User::where('email', 'editor@manusight.test')->firstOrFail();
        $this->reviewer1 = User::where('email', 'reviewer1@manusight.test')->firstOrFail();
        $this->reviewer2 = User::where('email', 'reviewer2@manusight.test')->firstOrFail();
        $this->reviewer3 = User::where('email', 'reviewer3@manusight.test')->firstOrFail();
        $this->twgCoordinator = User::where('email', 'twgcoordinator@manusight.test')->firstOrFail();
        $this->twgCopyeditor = User::where('email', 'twgcopyeditor@manusight.test')->firstOrFail();
        $this->twgTypesetter = User::where('email', 'twgtypesetter@manusight.test')->firstOrFail();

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
            'initial_assessment'
        );
        // EIC login: view "Initial Assessment" and decide approve/revision/reject.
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
            'initial_assessment'
        );

        $this->selectManuscriptFile($manuscript);

        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve',
            'Well-scoped and within journal aims. Approved to proceed.');
        // Author login: agreement_confirmation step should now be unlocked.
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
            'initial_assessment'
        );

        $this->feedback($manuscript, $this->eic, 'eic', null, 'revision',
            'Please clarify the methodology section and address reviewer concerns on topology scale before resubmission.',
            now()->addDays(14)->toDateString());
        // Author login: initial_assessment view should show the revision request
        // and the "upload revision files" action (storeRevision).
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
            'peer_review'
        );

        $this->selectManuscriptFile($manuscript);

        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve',
            'Initial assessment approved.');
        // EIC login: "editor_assignment" step - assign a Section Editor.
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
        );

        $this->selectManuscriptFile($manuscript);
        $manuscript->update(['assigned_editor_id' => $this->editor->id]);

        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve', 'Initial assessment approved.');
        // Editor login: "reviewer-assignment" step - invite reviewers from the pool.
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
            'peer_review'
        );

        $this->selectManuscriptFile($manuscript);
        $manuscript->update(['assigned_editor_id' => $this->editor->id]);
        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve', 'Initial assessment approved.');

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

        Review::create([
            'manuscript_id' => $manuscript->id,
            'reviewer_id' => $this->reviewer2->id,
            'comments_to_editor' => 'Draft in progress - methodology section still under review.',
            'comments_to_author_and_editor' => null,
            'recommendation' => null,
            'is_submitted' => false,
        ]);
        // Reviewer 1 login: pending invitation to accept/decline.
        // Reviewer 2 login: accepted, review in progress (draft saved).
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
            'peer_review'
        );

        $this->selectManuscriptFile($manuscript);
        $manuscript->update(['assigned_editor_id' => $this->editor->id]);
        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve', 'Initial assessment approved.');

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

        $review1 = Review::create([
            'manuscript_id' => $manuscript->id,
            'reviewer_id' => $this->reviewer1->id,
            'comments_to_editor' => 'Solid contribution, scope is well defined and matches current production stage handling.',
            'comments_to_author_and_editor' => 'Consider adding a sequence diagram for the endorsement handoff.',
            'recommendation' => 'minor_revision',
            'is_submitted' => true,
        ]);

        $attachment = $this->storeDummyFile('reviewer-attachments', 'Reviewer 1 Annotated Copy', $manuscript->title, $manuscript->reference_no);
        $review1->attachments()->create($attachment);

        Review::create([
            'manuscript_id' => $manuscript->id,
            'reviewer_id' => $this->reviewer2->id,
            'comments_to_editor' => 'Clear and directly usable by the development team.',
            'comments_to_author_and_editor' => 'No major concerns.',
            'recommendation' => 'accept',
            'is_submitted' => true,
        ]);
        // Editor login: reviews are in, "editor_recommendation" (evaluation) step is next.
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
            'peer_review'
        );

        $this->selectManuscriptFile($manuscript);
        $manuscript->update(['assigned_editor_id' => $this->editor->id]);
        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve', 'Initial assessment approved.');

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
        // EIC login: "final_editorial_decision" step - forwarded editor recommendation
        // and reviewer reports are ready to review.
    }

    // ------------------------------------------------------------------
    // Stage 9 - EIC rejected at final decision (terminal per current app logic)
    // ------------------------------------------------------------------
    private function stage09FinalDecisionRejected(): void
    {
        $manuscript = $this->baseManuscript(
            'A Comparative Study of Single Role_id vs Spatie Permission Architectures',
            'We compare a single role_id column model against a full permissions-and-roles package for multi-actor academic publishing platforms.',
            ['access control', 'software architecture'],
            'final_editorial_decision'
        );

        $this->selectManuscriptFile($manuscript);
        $manuscript->update(['assigned_editor_id' => $this->editor->id]);

        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve', 'Initial assessment approved.');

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
        // Terminal state - manuscript stays at 'final_editorial_decision' after
        // a reject decision (that's what EicDashboardController::submitFinalDecision
        // actually does today; there is no separate "rejected" stage yet).
    }

    // ------------------------------------------------------------------
    // Stage 10 - accepted at Final Editorial Decision, awaiting TWG
    // endorsement. NOTE: stage is 'twg_endorsement' (not 'production') here
    // because production is only reached once the EIC actually endorses it
    // via submitEndorsement() - see EicDashboardController. Seeding this as
    // 'production' would incorrectly surface it in the TWG Coordinator's
    // queue (TwgController filters on stage === 'production') before any
    // TWG feedback has been recorded.
    // ------------------------------------------------------------------
    private function stage10TwgEndorsementPending(): void
    {
        $manuscript = $this->baseManuscript(
            'Static Routing and HSRP Failover for Multi-Building Campus Networks',
            'We present a static routing and HSRP-based failover design validated in a multi-VLAN, multi-building campus network simulation.',
            ['HSRP', 'static routing', 'network design'],
            'twg_endorsement'
        );

        $this->selectManuscriptFile($manuscript);
        $manuscript->update(['assigned_editor_id' => $this->editor->id]);

        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve', 'Initial assessment approved.');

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
        // EIC login: "twg_endorsement" step - submit endorsement to move it into
        // the TWG Coordinator's queue.
    }

    // ------------------------------------------------------------------
    // Stage 11 - endorsed to TWG, coordinator must assign copyeditor/typesetter
    // ------------------------------------------------------------------
    private function stage11TwgRoleAssignmentPending(): void
    {
        $manuscript = $this->acceptedProductionManuscript(
            'Scraping and Normalizing Manuscript Data from Live OJS Installations',
            'This paper describes a scraping and normalization pipeline for collecting historical manuscript stage-duration data from live OJS installations to seed a timeline-estimation dataset.',
            ['data collection', 'OJS', 'ETL']
        );

        $this->feedback($manuscript, $this->eic, 'twg', null, 'endorse',
            'Endorsed - ready for TWG production handling.');
        // TWG Coordinator login: "twg_role_assignment" step (production_stage is
        // still null) - assign a Copyeditor and Typesetter.
    }

    // ------------------------------------------------------------------
    // Stage 12 - roles assigned, copyeditor must submit copyediting review
    // ------------------------------------------------------------------
    private function stage12CopyeditingReview(): void
    {
        $manuscript = $this->acceptedProductionManuscript(
            'Weighted Scoring for Reviewer Expertise, Availability, and Workload',
            'We detail a weighted scoring formula (Expertise 50%, Availability 30%, Workload Capacity 20%) used to rank candidate reviewers for a given manuscript.',
            ['reviewer recommendation', 'weighted scoring']
        );

        $this->feedback($manuscript, $this->eic, 'twg', null, 'endorse', 'Endorsed for production.');

        $manuscript->update([
            'assigned_copyeditor_id' => $this->twgCopyeditor->id,
            'assigned_typesetter_id' => $this->twgTypesetter->id,
            'production_stage' => 'copyediting_review',
            'copyediting_substage' => 'in_review',
        ]);

        ManuscriptIssue::create([
            'manuscript_id' => $manuscript->id,
            'raised_by' => $this->twgCopyeditor->id,
            'stage' => 'copyediting_review',
            'title' => 'Inconsistent citation style in Section 3',
            'description' => 'Mixed APA and IEEE citation formats found in the methodology section - needs author clarification before copyediting can proceed.',
            'priority' => 'medium',
            'status' => 'open',
        ]);
        // TWG Copyeditor login: "copyediting_review" step - submit review
        // (there's also an open issue flagged for this manuscript).
    }

    // ------------------------------------------------------------------
    // Stage 13 - copyediting approved, typesetter must submit layout review
    // ------------------------------------------------------------------
    private function stage13TypesettingReview(): void
    {
        $manuscript = $this->acceptedProductionManuscript(
            'Rasterizing Manuscript Pages for In-Browser Annotation',
            'This paper covers a page-rasterization approach enabling positional, rectangle-based annotation of manuscript PDFs directly in the browser.',
            ['PDF rendering', 'annotation', 'browser tooling']
        );

        $this->feedback($manuscript, $this->eic, 'twg', null, 'endorse', 'Endorsed for production.');

        $manuscript->update([
            'assigned_copyeditor_id' => $this->twgCopyeditor->id,
            'assigned_typesetter_id' => $this->twgTypesetter->id,
            'production_stage' => 'typesetting_layout_review',
            'copyediting_substage' => 'completed',
        ]);

        $manuscript->feedbacks()->create([
            'user_id' => $this->twgCopyeditor->id,
            'role_type' => 'twg',
            'stage' => 'copyediting_review',
            'recommendation' => 'approve',
            'remarks' => 'Copyediting complete - grammar, citation style, and formatting normalized.',
        ]);
        // TWG Typesetter login: "typesetting_layout_review" step - submit review.
    }

    // ------------------------------------------------------------------
    // Stage 14 - typesetting approved, TWG must generate the final proof
    // ------------------------------------------------------------------
    private function stage14FinalProofGeneration(): void
    {
        $manuscript = $this->acceptedProductionManuscript(
            'Azure DevOps Boards Configuration for a Three-Layer Capstone Monorepo',
            'We document a Scrum-template Azure DevOps Boards and Repos setup for a monorepo spanning frontend, backend, and ML microservice layers.',
            ['Azure DevOps', 'monorepo', 'Scrum']
        );

        $this->feedback($manuscript, $this->eic, 'twg', null, 'endorse', 'Endorsed for production.');

        $manuscript->update([
            'assigned_copyeditor_id' => $this->twgCopyeditor->id,
            'assigned_typesetter_id' => $this->twgTypesetter->id,
            'production_stage' => 'final_proof_generation',
            'copyediting_substage' => 'completed',
        ]);

        $manuscript->feedbacks()->create([
            'user_id' => $this->twgCopyeditor->id,
            'role_type' => 'twg',
            'stage' => 'copyediting_review',
            'recommendation' => 'approve',
            'remarks' => 'Copyediting complete.',
        ]);

        $manuscript->feedbacks()->create([
            'user_id' => $this->twgTypesetter->id,
            'role_type' => 'twg',
            'stage' => 'typesetting_layout_review',
            'recommendation' => 'approve',
            'remarks' => 'Layout finalized, matches journal template.',
        ]);
        // TWG Coordinator/Typesetter login: "final_proof_generation" step -
        // upload the generated final proof PDF.
    }

    // ------------------------------------------------------------------
    // Stage 15 - final proof generated, ready for publication
    // ------------------------------------------------------------------
    private function stage15ReadyForPublication(): void
    {
        $manuscript = $this->acceptedProductionManuscript(
            'UML Use Case and Activity Diagrams for a Seven-Actor Manuscript Lifecycle',
            'We present a full UML use case and activity diagram set covering Author, EIC, Editor, Reviewer, TWG, Admin, and System actors across the manuscript lifecycle.',
            ['UML', 'systems design', 'software modeling']
        );

        $this->feedback($manuscript, $this->eic, 'twg', null, 'endorse', 'Endorsed for production.');

        $manuscript->update([
            'assigned_copyeditor_id' => $this->twgCopyeditor->id,
            'assigned_typesetter_id' => $this->twgTypesetter->id,
            'production_stage' => 'ready_for_publication',
            'copyediting_substage' => 'completed',
        ]);

        $manuscript->feedbacks()->create([
            'user_id' => $this->twgCopyeditor->id,
            'role_type' => 'twg',
            'stage' => 'copyediting_review',
            'recommendation' => 'approve',
            'remarks' => 'Copyediting complete.',
        ]);

        $manuscript->feedbacks()->create([
            'user_id' => $this->twgTypesetter->id,
            'role_type' => 'twg',
            'stage' => 'typesetting_layout_review',
            'recommendation' => 'approve',
            'remarks' => 'Layout finalized.',
        ]);

        $proof = $this->storeDummyFile('manuscripts/proofs', $manuscript->title . ' - Final Proof', $manuscript->title, $manuscript->reference_no);
        $manuscript->files()->create(array_merge($proof, [
            'file_type' => 'final_proof',
            'version' => 1,
        ]));
        // Manuscript has completed every TWG production step and has a final
        // proof file on record. Note: no controller currently flips
        // manuscripts.stage to 'publication' automatically - see stage16 below.
    }

    // ------------------------------------------------------------------
    // Stage 16 - published (terminal state, set directly - no controller
    // action currently transitions a manuscript into this stage)
    // ------------------------------------------------------------------
    private function stage16Published(): void
    {
        $manuscript = $this->acceptedProductionManuscript(
            'ASJC-Based Subject Classification for a Scopus-Aligned Manuscript Dataset',
            'We classify a synthetic manuscript dataset against ASJC Scopus subject areas to support downstream reviewer-matching and timeline-estimation models.',
            ['ASJC', 'Scopus', 'dataset classification']
        );

        $this->feedback($manuscript, $this->eic, 'twg', null, 'endorse', 'Endorsed for production.');

        $manuscript->update([
            'assigned_copyeditor_id' => $this->twgCopyeditor->id,
            'assigned_typesetter_id' => $this->twgTypesetter->id,
            'production_stage' => 'ready_for_publication',
            'copyediting_substage' => 'completed',
            'stage' => 'publication',
        ]);

        $proof = $this->storeDummyFile('manuscripts/proofs', $manuscript->title . ' - Final Proof', $manuscript->title, $manuscript->reference_no);
        $manuscript->files()->create(array_merge($proof, [
            'file_type' => 'final_proof',
            'version' => 1,
        ]));
    }

    // ------------------------------------------------------------------
    // Stage 17 - round 1 revision requested and the author has already
    // re-uploaded the revised files. The manuscript sits at the 'revision'
    // stage waiting on the Editor to either (a) recommend directly, or
    // (b) send it out for a second round of peer review
    // (EditorController::storePostRevisionAction). This is the branch that
    // was previously never exercised by any seeded manuscript - no file in
    // the whole seeder had version > 1, so AuthorWorkflowController's
    // $revisionFiles query (whereNull/round_assigned filtering) and the
    // Editor's "revision" view had nothing real to render.
    // ------------------------------------------------------------------
    private function stage17RevisionFilesAwaitingEditor(): void
    {
        $manuscript = $this->baseManuscript(
            'Cold-Start Mitigation Strategies for Reviewer Recommendation Systems',
            'This paper evaluates hybrid content- and workload-based strategies for mitigating cold-start problems when recommending reviewers with sparse historical data.',
            ['cold start', 'recommender systems', 'peer review'],
            'revision'
        );

        $originalFile = $manuscript->files()->where('file_type', 'manuscript')->first();
        $originalFile->update(['is_selected' => false]);

        $manuscript->update(['assigned_editor_id' => $this->editor->id]);

        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve', 'Initial assessment approved.');

        // Round 1 - reviewer submitted, requested major revision, and left an
        // inline PDF comment (the annotation/"comments" feature).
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

        $review = Review::create([
            'manuscript_id' => $manuscript->id,
            'reviewer_id' => $this->reviewer1->id,
            'round' => 1,
            'comments_to_editor' => 'The cold-start baseline comparison is missing key related work; scope is otherwise sound.',
            'comments_to_author_and_editor' => 'Please expand the related-work comparison and re-run the sparse-data benchmark with a larger sample.',
            'recommendation' => 'major_revision',
            'is_submitted' => true,
        ]);

        $this->annotation(
            $manuscript,
            $originalFile,
            $this->reviewer1,
            'we mitigate cold-start using a hybrid weighting scheme',
            'Which baseline is this being compared against? Please cite or add a comparison table.',
            2
        );

        $this->feedback($manuscript, $this->editor, 'editor', 'editor_recommendation', 'major_revision',
            'Agreeing with the reviewer - please have the author expand related work and rerun benchmarks.', null, 1);

        $this->feedback($manuscript, $this->eic, 'eic', 'final_editorial_decision', 'major_revision',
            'Major revision required before this can proceed to a final decision.',
            now()->subDays(2)->toDateString(), 1);

        // Author has already re-uploaded the revised manuscript file. Per
        // ManuscriptController::storeRevision, since the manuscript is at
        // 'revision' (not 'initial_assessment'), round_assigned is set to the
        // current round instead of staying null.
        $revisedFile = $this->storeDummyFile(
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

        $this->annotation(
            $manuscript,
            $originalFile,
            $this->editor,
            'sparse-data benchmark',
            'Confirmed addressed in the revised upload - benchmark now includes the larger sample.',
            2
        );

        // Editor login: "revision" step - sees the revised file above and
        // chooses direct_recommendation vs second_round_review.
    }

    // ------------------------------------------------------------------
    // Stage 18 - the Editor chose "second_round_review" after Stage 17,
    // so the manuscript is now on round 2 of peer review. Exercises
    // current_round incrementing, the replicated round-2 file copy
    // (round_assigned bumped per file), and the editor-tracker's
    // "past round vs active round" branching.
    // ------------------------------------------------------------------
    private function stage18SecondRoundPeerReviewInProgress(): void
    {
        $manuscript = $this->baseManuscript(
            'Benchmarking Response-Time Distributions Across Editorial Workflow Stages',
            'We benchmark response-time distributions for each editorial workflow stage across a multi-journal dataset to identify systemic turnaround bottlenecks.',
            ['benchmarking', 'editorial workflow', 'turnaround time'],
            'peer_review'
        );
        $manuscript->update([
            'assigned_editor_id' => $this->editor->id,
            'current_round' => 2,
        ]);

        $originalFile = $manuscript->files()->where('file_type', 'manuscript')->first();
        $originalFile->update(['is_selected' => false]);

        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve', 'Initial assessment approved.');

        // --- Round 1 history (completed) ---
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

        Review::create([
            'manuscript_id' => $manuscript->id,
            'reviewer_id' => $this->reviewer2->id,
            'round' => 1,
            'comments_to_editor' => 'Methodology needs a second dataset before this is publishable.',
            'comments_to_author_and_editor' => 'Please validate against at least one additional journal dataset.',
            'recommendation' => 'major_revision',
            'is_submitted' => true,
        ]);

        $this->feedback($manuscript, $this->editor, 'editor', 'editor_recommendation', 'major_revision',
            'Recommend major revision - second dataset needed.', null, 1);

        $this->feedback($manuscript, $this->eic, 'eic', 'final_editorial_decision', 'major_revision',
            'Major revision required.', now()->subDays(9)->toDateString(), 1);

        // Round 1's revised file (uploaded by the author, same as Stage 17).
        $round1RevisedFile = $this->storeDummyFile(
            'manuscripts',
            $manuscript->title . ' - Manuscript (Revised)',
            $manuscript->title,
            $manuscript->reference_no
        );
        $round1RevisedFile = $manuscript->files()->create(array_merge($round1RevisedFile, [
            'file_type' => 'manuscript',
            'version' => 2,
            'is_selected' => false,
            'round_assigned' => 1,
        ]));

        // Editor reviewed the revision and started round 2, replicating the
        // selected file forward with round_assigned bumped to the new round
        // (mirrors EditorController::storePostRevisionAction exactly).
        $round2File = $round1RevisedFile->replicate();
        $round2File->round_assigned = 2;
        $round2File->is_selected = true;
        $round2File->save();

        $this->feedback($manuscript, $this->editor, 'editor', 'reviewer_assignment', 'new_round_started',
            'Editor initiated Review Round 2 after the author addressed the second-dataset request.', null, 2);

        // --- Round 2 (in progress) ---
        // NOTE: attach(), not sync() - sync() matches existing pivot rows by
        // reviewer_id alone, so reusing it for reviewer2 here would overwrite
        // their round-1 row instead of adding a separate round-2 one. There's
        // no unique constraint on (manuscript_id, reviewer_id), so multiple
        // rounds per reviewer are expected to coexist as separate rows.
        $manuscript->reviewers()->attach($this->reviewer2->id, [
            'status' => 'invited',
            'review_type' => 'Double Blind Review',
            'round' => 2,
            'date_invited' => now()->subDays(3),
            'response_due_date' => now()->addDays(2)->toDateString(),
            'review_due_date' => now()->addDays(16)->toDateString(),
        ]);

        $manuscript->reviewers()->attach($this->reviewer3->id, [
            'status' => 'in_progress',
            'review_type' => 'Double Blind Review',
            'round' => 2,
            'date_invited' => now()->subDays(6),
            'response_due_date' => now()->addDays(2)->toDateString(),
            'review_due_date' => now()->addDays(16)->toDateString(),
            'response_date' => now()->subDays(5)->toDateString(),
        ]);

        Review::create([
            'manuscript_id' => $manuscript->id,
            'reviewer_id' => $this->reviewer3->id,
            'round' => 2,
            'comments_to_editor' => 'Second dataset addition looks solid so far - draft in progress.',
            'comments_to_author_and_editor' => null,
            'recommendation' => null,
            'is_submitted' => false,
        ]);

        $this->annotation(
            $manuscript,
            $round2File,
            $this->reviewer3,
            'validated against the IJSE 2025 dataset',
            'Good addition - can you also report the variance across folds?',
            4
        );

        // Editor/Reviewer login: "peer_review" step, round 2 - reviewer2
        // pending invitation, reviewer3 drafting; round 1 is viewable as a
        // completed past round via the round switcher.
    }

    // ------------------------------------------------------------------
    // Stage 19 - regression case for the TWG Endorsement button bug: the
    // manuscript was previously sent back by the TWG Coordinator
    // (not_endorse), returned to Final Editorial Decision, and has just
    // been re-accepted by the EIC. It is back at 'twg_endorsement' awaiting
    // a fresh decision. Confirms the Endorse/Send Back buttons show up
    // again instead of staying hidden because of the earlier not_endorse
    // feedback (or the stale 'production' stage bug) still being in history.
    // ------------------------------------------------------------------
    private function stage19TwgSentBackThenReAccepted(): void
    {
        $manuscript = $this->baseManuscript(
            'Duplicate-Submission Detection Using TF-IDF Similarity Thresholds',
            'We evaluate TF-IDF cosine similarity thresholds for flagging likely duplicate or near-duplicate manuscript submissions prior to editorial assignment.',
            ['duplicate detection', 'TF-IDF', 'text similarity'],
            'twg_endorsement'
        );

        $this->selectManuscriptFile($manuscript);
        $manuscript->update(['assigned_editor_id' => $this->editor->id]);

        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve', 'Initial assessment approved.');

        $this->feedback($manuscript, $this->editor, 'editor', 'editor_recommendation', 'accept',
            'Recommend acceptance.', null, 1);

        // First pass: EIC accepted, TWG sent it back.
        $this->feedback($manuscript, $this->eic, 'eic', 'final_editorial_decision', 'accept',
            'Accepted for production.', null, 1);

        $this->feedback($manuscript, $this->eic, 'twg', 'twg_endorsement', 'not_endorse',
            'Please confirm the co-author affiliations before this goes to production - they do not match the submission form.');

        // Editor/EIC addressed the issue and the EIC re-accepted at Final
        // Editorial Decision, which correctly routes back to
        // 'twg_endorsement' (not straight to 'production') per the fixed
        // submitFinalDecision(). No new TWG feedback exists yet for this
        // second pass, so the Endorse/Send Back buttons must be visible.
        $this->feedback($manuscript, $this->eic, 'eic', 'final_editorial_decision', 'accept',
            'Co-author affiliations confirmed with the author. Re-accepted for production.', null, 1);

        // EIC login: "twg_endorsement" step - Endorsement History should show
        // the earlier "not endorse" entry, but the decision buttons must be
        // active again (not stuck on "already endorsed").
    }

    // ==================================================================
    // Shared helpers
    // ==================================================================

    /**
     * Convenience wrapper for the common "accepted, EIC final-decision done,
     * moved into production" precondition shared by every TWG-stage manuscript.
     */
    private function acceptedProductionManuscript(string $title, string $abstract, array $keywords): Manuscript
    {
        $manuscript = $this->baseManuscript($title, $abstract, $keywords, 'production');
        $this->selectManuscriptFile($manuscript);
        $manuscript->update(['assigned_editor_id' => $this->editor->id]);

        $this->feedback($manuscript, $this->eic, 'eic', null, 'approve', 'Initial assessment approved.');
        $this->feedback($manuscript, $this->editor, 'editor', 'editor_recommendation', 'accept', 'Recommend acceptance.');
        $this->feedback($manuscript, $this->eic, 'eic', 'final_editorial_decision', 'accept', 'Accepted for production.');

        return $manuscript;
    }

    private function baseManuscript(string $title, string $abstract, array $keywords, string $stage): Manuscript
    {
        $refNo = $this->nextReferenceNo();

        $manuscript = Manuscript::create([
            'user_id' => $this->author->id,
            'journal_id' => $this->journal->id,
            'reference_no' => $refNo,
            'title' => $title,
            'subtitle' => null,
            'abstract' => $abstract,
            'page_count' => random_int(8, 22),
            'stage' => $stage,
        ]);

        foreach ($keywords as $keyword) {
            $manuscript->keywords()->create(['keyword' => $keyword]);
        }

        $manuscript->coAuthors()->create([
            'name' => 'Cristina Fernandez',
            'email' => 'cristina.fernandez@example.test',
            'affiliation' => 'Polytechnic University of the Philippines',
            'role' => 'Co-Author',
        ]);

        $mainFile = $this->storeDummyFile('manuscripts', "{$title} - Manuscript", $title, $refNo);
        $manuscript->files()->create(array_merge($mainFile, [
            'file_type' => 'manuscript',
            'version' => 1,
        ]));

        $coverLetter = $this->storeDummyFile('cover_letters', "{$title} - Cover Letter", $title, $refNo);
        $manuscript->files()->create(array_merge($coverLetter, [
            'file_type' => 'cover_letter',
            'version' => 1,
        ]));

        return $manuscript;
    }

    /** Mirrors what EicDashboardController does when a decision is approved/accepted. */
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

    /**
     * Seeds a reviewer/editor inline PDF annotation (the "comments" feature -
     * highlighted text + a note, positioned on a specific page of a file).
     */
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
        $number = str_pad((string) $this->refSeq++, $this->journal->ref_digits, '0', STR_PAD_LEFT);

        return "{$this->journal->ref_prefix}-{$this->journal->ref_year}-{$number}";
    }

    /**
     * Writes a minimal, valid single-page PDF to the public disk and returns
     * the file attributes ready to merge into a ManuscriptFile/ReviewAttachment
     * create() call. Placeholder content only - not a real manuscript.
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