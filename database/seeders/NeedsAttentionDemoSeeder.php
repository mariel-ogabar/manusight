<?php

namespace Database\Seeders;

use App\Models\EditorialFeedback;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\StageSchedule;
use App\Models\SubjectArea;
use App\Models\User;
use App\Services\Alerts\AlertEngine;
use App\Services\Alerts\AlertService;
use App\Services\Monitoring\NeedsAttentionQuery;
use App\Services\Monitoring\StageMonitor;
use App\Services\TimelineScheduler;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Fills the "Needs Attention" dashboard tiles (Overdue, At Risk, Approaching,
 * Awaiting Action, Blocked) for the MAIN demo accounts, so you can log in as
 * eic@ / editor@ / author@ / twgcoordinator@ / publicationdirector@ and see
 * real numbers without stepping manuscripts through the workflow by hand.
 *
 *   php artisan db:seed --class=NeedsAttentionDemoSeeder
 *
 * - Every manuscript belongs to the ARJIT demo journal and is dated relative
 *   to today, so each scenario is still "live" whenever you run it.
 * - Safe to re-run: it replaces its own manuscripts (reference_no ARJIT-NA-*)
 *   and never touches WorkflowDemoSeeder or TimelineMonitoringDemoSeeder data.
 * - Alerts are recorded silently (nobody is emailed).
 * - Tile counts come from the cached stage status, so the seeder runs the
 *   StageMonitor on every scenario and prints the resulting counts per account.
 *
 * These are timeline-only fixtures (no uploaded files), meant for the dashboard
 * tiles, the /needs-attention list and the Timeline Estimation modal.
 * All demo users share the password Demo1234!.
 */
class NeedsAttentionDemoSeeder extends Seeder
{
    private Journal $journal;
    private User $eic;
    private User $editor;
    private User $author;
    private User $twg;
    private User $reviewer1;
    private User $reviewer2;
    private int $subjectAreaId;
    private int $n = 0;

    /**
     * Scenario label (what the demo is showing) => the proper manuscript title shown in lists.
     * The label is kept in the subtitle (shown under the title in the manuscripts list) and the abstract.
     */
    private const TITLES = [
        'Peer review 8 days overdue'                   => 'A Comparative Study of Transformer Models for Low-Resource Language Translation',
        'Revision overdue (author)'                    => 'Federated Learning for Privacy-Preserving Analysis of Health Records',
        'Peer review at risk: 2 days left'             => 'Edge Computing Architectures for Real-Time Traffic Monitoring',
        'Peer review at risk: reviews behind schedule' => 'Anomaly Detection in Network Traffic Using Graph Neural Networks',
        'Peer review due in 3 days'                    => 'Adoption of Cloud-Native Microservices in Government Information Systems',
        'Awaiting EIC initial assessment'              => 'Usability Evaluation of Mobile Banking Applications Among Older Adults',
        'Awaiting editor assignment'                   => 'Blockchain-Based Credential Verification for Higher Education Institutions',
        'Awaiting reviewer assignment'                 => 'Machine Learning Approaches to Predicting Software Defect Density',
        'Silent reviewer'                              => 'Explainable AI for Credit Risk Assessment in Microfinance',
        'Blocked: author agreement pending'            => 'A Lightweight Intrusion Detection Framework for IoT Sensor Networks',
        'Blocked: waiting for TWG endorsement'         => 'Digital Twin Frameworks for Smart Campus Energy Management',
    ];

    public function run(TimelineScheduler $scheduler, StageMonitor $monitor, AlertEngine $engine, AlertService $alerts): void
    {
        $previousNotify = config('timeline.notify');
        $previousMode   = config('timeline.scheduling_mode');

        // Nobody gets emailed, and dates lay out automatically so the replayed stages cascade.
        config(['timeline.notify' => false, 'timeline.scheduling_mode' => 'auto']);

        try {
            $this->prepare();

            // Re-running replaces the previous scenarios instead of piling up more.
            Manuscript::where('reference_no', 'like', 'ARJIT-NA-%')->get()->each->delete();

            $built = $this->build($scheduler);

            foreach ($built as $manuscript) {
                $monitor->refresh($manuscript->fresh(), null, false);
            }

            $engine->run(null, true); // record alerts, notify nobody
            $alerts->adoptPending();
        } finally {
            config(['timeline.notify' => $previousNotify, 'timeline.scheduling_mode' => $previousMode]);
        }

        $this->report();
    }

    // ------------------------------------------------------------------

    private function prepare(): void
    {
        $this->call(RoleSeeder::class);

        if (! User::where('email', 'eic@manusight.test')->exists()) {
            $this->call(DemoUsersSeeder::class);
        }

        $journal = Journal::where('abbreviation', DemoJournalSeeder::ABBREVIATION)->first();
        if (! $journal) {
            $this->call(DemoJournalSeeder::class);
            $journal = Journal::where('abbreviation', DemoJournalSeeder::ABBREVIATION)->firstOrFail();
        }
        $this->journal = $journal;

        $this->eic       = User::where('email', 'eic@manusight.test')->firstOrFail();
        $this->editor    = User::where('email', 'editor@manusight.test')->firstOrFail();
        $this->author    = User::where('email', 'author@manusight.test')->firstOrFail();
        $this->twg       = User::where('email', 'twgcoordinator@manusight.test')->firstOrFail();
        $this->reviewer1 = User::where('email', 'reviewer1@manusight.test')->firstOrFail();
        $this->reviewer2 = User::where('email', 'reviewer2@manusight.test')->firstOrFail();

        // The tiles are scoped through journals.eic_id / twg_coordinator_id.
        // Only fill them in when empty: never take a journal away from its real EIC.
        $this->journal->forceFill([
            'eic_id'             => $this->journal->eic_id ?? $this->eic->id,
            'twg_coordinator_id' => $this->journal->twg_coordinator_id ?? $this->twg->id,
        ])->save();

        $this->subjectAreaId = (SubjectArea::query()->first()
            ?? SubjectArea::create(['name' => 'Information and Communications Technology']))->id;
    }

    /** @return list<Manuscript> */
    private function build(TimelineScheduler $scheduler): array
    {
        $today = CarbonImmutable::today();
        $made  = [];

        // ---------------- OVERDUE ----------------

        // Peer review ended 8 days ago and reviews are still out (editor + EIC + director see it).
        $m = $this->manuscript('Peer review 8 days overdue', 'peer_review', $this->editor->id);
        $this->peerReview($scheduler, $m, $today->subDays(24));
        $this->reviewers($m, [[$this->reviewer1, 'in_progress'], [$this->reviewer2, 'in_progress']]);
        $made[] = $m;

        // Author's revision deadline passed 5 days ago (the author sees this one).
        $m = $this->manuscript('Revision overdue (author)', 'revision', $this->editor->id);
        $scheduler->initialize($m, $today->subDays(30));
        EditorialFeedback::create([
            'manuscript_id' => $m->id, 'user_id' => $this->eic->id, 'role_type' => 'eic',
            'recommendation' => 'revision', 'remarks' => 'Please revise.', 'deadline' => $today->subDays(5)->toDateString(),
        ]);
        foreach ([['initial_assessment', 30, 28], ['peer_review', 27, 12]] as [$stage, $from, $to]) {
            $scheduler->markStarted($m, $stage, $today->subDays($from));
            $scheduler->markCompleted($m, $stage, $today->subDays($to), (float) ($from - $to));
        }
        $scheduler->markStarted($m, 'revision', $today->subDays(11));
        $made[] = $m;

        // ---------------- AT RISK ----------------

        // Less than 20% of the schedule is left (2 of 14 days) and no review is in yet.
        $m = $this->manuscript('Peer review at risk: 2 days left', 'peer_review', $this->editor->id);
        $this->peerReview($scheduler, $m, $today->subDays(14));
        $this->reviewers($m, [[$this->reviewer1, 'in_progress'], [$this->reviewer2, 'in_progress']]);
        $made[] = $m;

        // Plenty of days left, but the schedule is being used faster than reviews come in.
        $m = $this->manuscript('Peer review at risk: reviews behind schedule', 'peer_review', $this->editor->id);
        $this->peerReview($scheduler, $m, $today->subDays(9));
        $this->reviewers($m, [[$this->reviewer1, 'in_progress'], [$this->reviewer2, 'in_progress']]);
        $made[] = $m;

        // ---------------- APPROACHING ----------------

        // Due in 3 days, one of two reviews submitted: nothing is wrong, the deadline is just close.
        $m = $this->manuscript('Peer review due in 3 days', 'peer_review', $this->editor->id);
        $this->peerReview($scheduler, $m, $today->subDays(13));
        $this->reviewers($m, [[$this->reviewer1, 'review_submitted'], [$this->reviewer2, 'in_progress']]);
        $made[] = $m;

        // ---------------- AWAITING ACTION ----------------

        // The EIC has not made the initial assessment decision yet.
        $m = $this->manuscript('Awaiting EIC initial assessment', 'initial_assessment', null);
        $scheduler->initialize($m, $today->subDays(2));
        $scheduler->markStarted($m, 'initial_assessment', $today->subDays(2));
        $made[] = $m;

        // Peer review has begun but the EIC has not assigned an editor.
        $m = $this->manuscript('Awaiting editor assignment', 'peer_review', null);
        $this->peerReview($scheduler, $m, $today->subDays(5));
        $made[] = $m;

        // The editor has not invited any reviewers yet.
        $m = $this->manuscript('Awaiting reviewer assignment', 'peer_review', $this->editor->id);
        $this->peerReview($scheduler, $m, $today->subDays(4));
        $made[] = $m;

        // An invited reviewer is silent past the response due date.
        $m = $this->manuscript('Silent reviewer', 'peer_review', $this->editor->id);
        $this->peerReview($scheduler, $m, $today->subDays(6));
        DB::table('manuscript_reviewer')->insert([
            'manuscript_id' => $m->id, 'reviewer_id' => $this->reviewer1->id, 'round' => 1, 'status' => 'invited',
            'response_due_date' => $today->subDays(4)->toDateString(), 'review_due_date' => $today->addDays(8)->toDateString(),
        ]);
        $made[] = $m;

        // ---------------- BLOCKED ----------------

        // EIC approved, but the author has not confirmed the agreement: peer review cannot start.
        $m = $this->manuscript('Blocked: author agreement pending', 'initial_assessment', null);
        $scheduler->initialize($m, $today->subDays(3));
        $scheduler->markStarted($m, 'initial_assessment', $today->subDays(3));
        $scheduler->markCompleted($m, 'initial_assessment', $today->subDays(1), 2.0);
        EditorialFeedback::create([
            'manuscript_id' => $m->id, 'user_id' => $this->eic->id, 'role_type' => 'eic',
            'recommendation' => 'approve', 'remarks' => 'Approved for peer review.',
        ]);
        $made[] = $m;

        // Peer review is done, production cannot start until the TWG endorses.
        $m = $this->manuscript('Blocked: waiting for TWG endorsement', 'twg_endorsement', $this->editor->id);
        $scheduler->initialize($m, $today->subDays(20));
        foreach ([['initial_assessment', 20, 18], ['peer_review', 17, 3]] as [$stage, $from, $to]) {
            $scheduler->markStarted($m, $stage, $today->subDays($from));
            $scheduler->markCompleted($m, $stage, $today->subDays($to), (float) ($from - $to));
        }
        $scheduler->skipStage($m, 'revision', true);
        $made[] = $m;

        return $made;
    }

    // ------------------------------------------------------------------

    private function manuscript(string $scenario, string $stage, ?int $editorId): Manuscript
    {
        $this->n++;

        $m = Manuscript::create([
            'user_id' => $this->author->id, 'journal_id' => $this->journal->id,
            'reference_no' => 'ARJIT-NA-' . str_pad((string) $this->n, 3, '0', STR_PAD_LEFT) . '-' . uniqid(),
            'title' => self::TITLES[$scenario] ?? $scenario, 'subtitle' => $scenario, 'abstract' => "Needs Attention demo scenario: {$scenario}.", 'subject_area_id' => $this->subjectAreaId,
            'page_count' => 10, 'stage' => $stage, 'assigned_editor_id' => $editorId,
        ]);

        foreach (array_keys(StageSchedule::STAGES) as $i => $s) {
            MlPrediction::create([
                'manuscript_id' => $m->id, 'stage' => $s, 'model_version' => 'demo_v1',
                'predicted_days' => [3, 14, 7, 5, 2][$i], 'predicted_at' => now(),
            ]);
        }

        return $m;
    }

    /** Initial assessment done in 2 days, peer review started the day after that. */
    private function peerReview(TimelineScheduler $scheduler, Manuscript $m, CarbonImmutable $start): void
    {
        $scheduler->initialize($m, $start);
        $scheduler->markStarted($m, 'initial_assessment', $start);
        $scheduler->markCompleted($m, 'initial_assessment', $start->addDays(2), 2.0);
        $scheduler->markStarted($m, 'peer_review', $start->addDays(3));
    }

    /** @param list<array{0: User, 1: string}> $assignments */
    private function reviewers(Manuscript $m, array $assignments): void
    {
        $today = CarbonImmutable::today();

        foreach ($assignments as [$reviewer, $status]) {
            DB::table('manuscript_reviewer')->insert([
                'manuscript_id' => $m->id, 'reviewer_id' => $reviewer->id, 'round' => 1, 'status' => $status,
                'response_due_date' => $today->subDays(20)->toDateString(), 'review_due_date' => $today->addDays(5)->toDateString(),
            ]);
        }
    }

    private function report(): void
    {
        if (! $this->command) {
            return;
        }

        $query = app(NeedsAttentionQuery::class);
        $rows  = [];

        foreach ([
            'eic@manusight.test', 'editor@manusight.test', 'author@manusight.test',
            'twgcoordinator@manusight.test', 'publicationdirector@manusight.test',
        ] as $email) {
            $user = User::where('email', $email)->first();
            if (! $user) {
                continue;
            }
            $c      = $query->counts($user);
            $rows[] = [$email, $c['overdue'], $c['at_risk'], $c['approaching'], $c['awaiting_action'], $c['blocked']];
        }

        $this->command->info("Seeded {$this->n} Needs Attention scenarios. Tile counts per demo account (password Demo1234!):");
        $this->command->table(['Account', 'Overdue', 'At Risk', 'Approaching', 'Awaiting', 'Blocked'], $rows);
    }
}