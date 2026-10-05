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
use App\Services\TimelineScheduler;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * One manuscript per monitoring scenario, dated relative to today so every
 * scenario is still "live" whenever the seeder runs. Dev/demo data only.
 *
 *   php artisan db:seed --class=TimelineMonitoringDemoSeeder
 *
 * Alerts are recorded silently (nobody is emailed) so the demo inbox starts
 * empty; run `php artisan timeline:monitor` afterwards to see new ones.
 * All demo users share the password Demo1234!.
 */
class TimelineMonitoringDemoSeeder extends Seeder
{
    private Journal $journal;
    private User $eic;
    private User $editor;
    private User $author;
    private User $twg;
    private int $subjectAreaId;
    private int $n = 0;

    public function run(TimelineScheduler $scheduler, AlertEngine $engine, AlertService $alerts): void
    {
        // Workflow hooks raise alerts while the data is built; keep every one of them silent.
        $previous     = config('timeline.notify');
        $previousMode = config('timeline.scheduling_mode');
        config(['timeline.notify' => false]);

        // The scenarios replay completed stages and expect later dates to follow them, so the
        // seed data is built with the automatic layout. The EIC can still edit it by calendar.
        config(['timeline.scheduling_mode' => 'auto']);

        try {
            // Re-running replaces the previous scenarios (they are dated relative to today, so a
            // refresh keeps them live) instead of adding 7 more manuscripts every time.
            Manuscript::where('reference_no', 'like', 'JTM-DEMO-%')->get()->each->delete();

            $this->build($scheduler, $engine);
            $alerts->adoptPending();
        } finally {
            config(['timeline.notify' => $previous, 'timeline.scheduling_mode' => $previousMode]);
        }
    }

    private function build(TimelineScheduler $scheduler, AlertEngine $engine): void
    {
        $this->call(RoleSeeder::class);

        $this->eic    = $this->user('monitor-eic@manusight.test', 'eic', 'Monitor', 'Eic');
        $this->editor = $this->user('monitor-editor@manusight.test', 'editor', 'Monitor', 'Editor');
        $this->author = $this->user('monitor-author@manusight.test', 'author', 'Monitor', 'Author');
        $this->twg    = $this->user('monitor-twg@manusight.test', 'twg_coordinator', 'Monitor', 'Twg');
        $this->user('monitor-director@manusight.test', 'publication_director', 'Monitor', 'Director');

        $this->subjectAreaId = SubjectArea::firstOrCreate(['name' => 'Monitoring Demo'])->id;
        $this->journal = Journal::firstOrCreate(['abbreviation' => 'MON-DEMO'], [
            'title' => 'Journal of Timeline Monitoring (demo)', 'acronym' => 'JTM', 'description' => 'Demo journal.',
            'ref_prefix' => 'JTM', 'ref_year' => (string) now()->year, 'ref_digits' => 4,
            'eic_id' => $this->eic->id, 'twg_coordinator_id' => $this->twg->id, 'is_active' => true,
        ]);

        $today = CarbonImmutable::today();

        // 1. Peer review 6 days overdue: escalated to EIC + publication director (critical).
        $m = $this->manuscript('Overdue peer review (day 5+ escalation)', 'peer_review', $this->editor->id);
        $this->peerReview($scheduler, $m, $today->subDays(21));

        // 2. Peer review due tomorrow: urgent deadline alert for the editor.
        $m = $this->manuscript('Deadline tomorrow', 'peer_review', $this->editor->id);
        $this->peerReview($scheduler, $m, $today->subDays(15));

        // 3. Peer review running, invited reviewer silent past the response date.
        $m = $this->manuscript('Silent reviewer', 'peer_review', $this->editor->id);
        $this->peerReview($scheduler, $m, $today->subDays(6));
        $reviewer = $this->user('monitor-reviewer@manusight.test', 'reviewer', 'Monitor', 'Reviewer');
        DB::table('manuscript_reviewer')->insert([
            'manuscript_id' => $m->id, 'reviewer_id' => $reviewer->id, 'round' => 1, 'status' => 'invited',
            'response_due_date' => $today->subDays(4)->toDateString(), 'review_due_date' => $today->addDays(8)->toDateString(),
        ]);

        // 4. EIC approved, author has not confirmed the agreement: peer review is blocked.
        $m = $this->manuscript('Blocked by author agreement', 'initial_assessment', null);
        $scheduler->initialize($m, $today->subDays(2));
        $scheduler->markStarted($m, 'initial_assessment', $today->subDays(2));
        EditorialFeedback::create([
            'manuscript_id' => $m->id, 'user_id' => $this->eic->id, 'role_type' => 'eic',
            'recommendation' => 'approve', 'remarks' => 'Approved for peer review.',
        ]);

        // 5. New ML estimate longer than the schedule: timeline-risk alert for the EIC.
        $m = $this->manuscript('ML timeline risk', 'peer_review', $this->editor->id);
        $this->peerReview($scheduler, $m, $today->subDays(3));
        MlPrediction::where('manuscript_id', $m->id)->where('stage', 'peer_review')->first()->update([
            'predicted_days' => 20, 'model_version' => 'demo_recalc', 'input_features' => ['current_prediction_inputs' => []],
        ]);

        // 6. Author revision deadline passed: reminders go to the author, one per level.
        $m = $this->manuscript('Revision overdue (author)', 'revision', $this->editor->id);
        $scheduler->initialize($m, $today->subDays(30));
        // The EIC's deadline exists before any hook evaluates the revision stage (alert levels only ever rise).
        EditorialFeedback::create([
            'manuscript_id' => $m->id, 'user_id' => $this->eic->id, 'role_type' => 'eic',
            'recommendation' => 'revision', 'remarks' => 'Please revise.', 'deadline' => $today->subDays(4)->toDateString(),
        ]);
        foreach ([['initial_assessment', 30, 28], ['peer_review', 27, 12]] as [$stage, $from, $to]) {
            $scheduler->markStarted($m, $stage, $today->subDays($from));
            $scheduler->markCompleted($m, $stage, $today->subDays($to), (float) ($from - $to));
        }
        $scheduler->markStarted($m, 'revision', $today->subDays(11));

        // 7. On track: nothing should fire (control case).
        $m = $this->manuscript('On track', 'peer_review', $this->editor->id);
        $this->peerReview($scheduler, $m, $today->subDays(1));

        $totals = $engine->run(null, true); // record alerts, notify nobody
        $this->command?->info("Seeded {$this->n} scenarios; {$totals['created']} alerts recorded silently.");
    }

    private function manuscript(string $title, string $stage, ?int $editorId): Manuscript
    {
        $this->n++;

        $m = Manuscript::create([
            'user_id' => $this->author->id, 'journal_id' => $this->journal->id,
            'reference_no' => 'JTM-DEMO-' . str_pad((string) $this->n, 3, '0', STR_PAD_LEFT) . '-' . uniqid(),
            'title' => $title, 'abstract' => 'Monitoring demo scenario.', 'subject_area_id' => $this->subjectAreaId,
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

    /** Initial assessment done in 2 days, peer review started the day after $start + 3. */
    private function peerReview(TimelineScheduler $scheduler, Manuscript $m, CarbonImmutable $start): void
    {
        $scheduler->initialize($m, $start);
        $scheduler->markStarted($m, 'initial_assessment', $start);
        $scheduler->markCompleted($m, 'initial_assessment', $start->addDays(2), 2.0);
        $scheduler->markStarted($m, 'peer_review', $start->addDays(3));
    }

    private function user(string $email, string $role, string $first, string $last): User
    {
        $u = User::firstOrCreate(['email' => $email], [
            'first_name' => $first, 'last_name' => $last,
            'password' => Hash::make('Demo1234!'), 'email_verified_at' => now(),
        ]);
        $u->syncRoles([$role]);

        return $u;
    }
}
