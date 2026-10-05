<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\EicDashboardController;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\StageSchedule;
use App\Models\SubjectArea;
use App\Models\User;
use App\Services\Monitoring\NeedsAttentionQuery;
use App\Services\TimelineScheduler;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Phase 7: the role-scoped "Needs Attention" counts and drill-down, and the
 * EIC dashboard no longer listing other EICs' journals.
 *
 * Two journals so scoping is visible:
 *   J1 (eic1, twg1)   m1: author1, editor1, reviewer1 on peer review, copyeditor1
 *   J2 (eic2, twg2)   m2: author2, editor2
 * Cached statuses are written straight onto stage_schedules (the monitor's job).
 */
class NeedsAttentionTest extends TestCase
{
    use RefreshDatabase;

    private TimelineScheduler $scheduler;
    private NeedsAttentionQuery $query;

    private User $eic1, $eic2, $editor1, $editor2, $author1, $author2, $reviewer1, $reviewer2;
    private User $twg1, $twg2, $copyeditor1, $director;
    private Manuscript $m1, $m2;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->seed(RoleSeeder::class);
        $this->scheduler = app(TimelineScheduler::class);
        $this->query = app(NeedsAttentionQuery::class);

        $this->eic1        = $this->makeUser('eic1', 'eic');
        $this->eic2        = $this->makeUser('eic2', 'eic');
        $this->editor1     = $this->makeUser('editor1', 'editor');
        $this->editor2     = $this->makeUser('editor2', 'editor');
        $this->author1     = $this->makeUser('author1', 'author');
        $this->author2     = $this->makeUser('author2', 'author');
        $this->reviewer1   = $this->makeUser('reviewer1', 'reviewer');
        $this->reviewer2   = $this->makeUser('reviewer2', 'reviewer');
        $this->twg1        = $this->makeUser('twg1', 'twg_coordinator');
        $this->twg2        = $this->makeUser('twg2', 'twg_coordinator');
        $this->copyeditor1 = $this->makeUser('copyeditor1', 'twg_member');
        $this->director    = $this->makeUser('director', 'publication_director');

        $j1 = $this->journal('J1', $this->eic1, $this->twg1);
        $j2 = $this->journal('J2', $this->eic2, $this->twg2);

        $this->m1 = $this->manuscript($j1, $this->author1, $this->editor1);
        $this->m2 = $this->manuscript($j2, $this->author2, $this->editor2);

        $this->m1->update(['assigned_copyeditor_id' => $this->copyeditor1->id]);
        $this->m1->reviewers()->attach($this->reviewer1->id, ['round' => 1, 'status' => 'accepted']);

        // m1: peer review overdue, revision at risk, production blocked.  m2: peer review overdue.
        $this->setStatus($this->m1, 'peer_review', 'overdue');
        $this->setStatus($this->m1, 'revision', 'at_risk');
        $this->setStatus($this->m1, 'production', 'blocked');
        $this->setStatus($this->m2, 'peer_review', 'overdue');
    }

    private function makeUser(string $name, string $role): User
    {
        $user = User::create([
            'first_name' => ucfirst($name), 'last_name' => 'Test', 'email' => "{$name}@manusight.test",
            'password' => Hash::make('Demo1234!'), 'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function journal(string $abbr, User $eic, User $twg): Journal
    {
        return Journal::create([
            'title' => "Journal {$abbr}", 'abbreviation' => $abbr . '-' . uniqid(), 'acronym' => $abbr,
            'description' => 'Test journal.', 'ref_prefix' => $abbr, 'ref_year' => (string) now()->year,
            'ref_digits' => 4, 'eic_id' => $eic->id, 'twg_coordinator_id' => $twg->id, 'is_active' => true,
        ]);
    }

    private function manuscript(Journal $journal, User $author, User $editor): Manuscript
    {
        $m = Manuscript::create([
            'user_id' => $author->id, 'journal_id' => $journal->id, 'reference_no' => $journal->acronym . '-' . uniqid(),
            'title' => 'A Study on Something Biological', 'abstract' => 'Test abstract.',
            'subject_area_id' => SubjectArea::firstOrCreate(['name' => 'Biology'])->id, 'page_count' => 10,
            'stage' => 'peer_review', 'assigned_editor_id' => $editor->id,
        ]);

        foreach (array_keys(StageSchedule::STAGES) as $i => $stage) {
            MlPrediction::create([
                'manuscript_id' => $m->id, 'stage' => $stage, 'model_version' => 'test_v1',
                'predicted_days' => [3, 14, 7, 5, 2][$i], 'predicted_at' => now(),
            ]);
        }
        $this->scheduler->initialize($m, CarbonImmutable::parse('2026-10-01'));

        return $m;
    }

    private function setStatus(Manuscript $m, string $stage, string $status): void
    {
        StageSchedule::where('manuscript_id', $m->id)->where('stage', $stage)->update(['status' => $status]);
    }

    private function refs(User $user, ?string $category = null): array
    {
        return $this->query->items($user, $category)
            ->map(fn ($r) => $r->manuscript_id . ':' . $r->stage)->sort()->values()->all();
    }

    // ------------------------------------------------------------ scoping

    public function test_the_eic_sees_only_their_own_journals(): void
    {
        $this->assertSame(
            [$this->m1->id . ':peer_review', $this->m1->id . ':production', $this->m1->id . ':revision'],
            $this->refs($this->eic1)
        );
        $this->assertSame([$this->m2->id . ':peer_review'], $this->refs($this->eic2));

        $this->assertSame(
            ['overdue' => 1, 'at_risk' => 1, 'approaching' => 0, 'awaiting_action' => 0, 'blocked' => 1],
            $this->query->counts($this->eic1)
        );
    }

    public function test_an_editor_sees_only_manuscripts_assigned_to_them(): void
    {
        $this->assertCount(3, $this->refs($this->editor1));
        $this->assertSame([$this->m2->id . ':peer_review'], $this->refs($this->editor2));
    }

    public function test_an_author_sees_only_their_own_manuscripts(): void
    {
        $this->assertCount(3, $this->refs($this->author1));
        $this->assertSame([$this->m2->id . ':peer_review'], $this->refs($this->author2));
    }

    public function test_a_reviewer_sees_only_peer_review_of_manuscripts_they_review(): void
    {
        $this->assertSame([$this->m1->id . ':peer_review'], $this->refs($this->reviewer1));
        $this->assertSame([], $this->refs($this->reviewer2));
    }

    public function test_a_twg_coordinator_sees_their_journals_and_a_twg_member_only_their_assignments(): void
    {
        $this->assertCount(3, $this->refs($this->twg1));
        $this->assertSame([$this->m2->id . ':peer_review'], $this->refs($this->twg2));

        $this->assertCount(3, $this->refs($this->copyeditor1));
        $this->assertSame([], $this->refs($this->makeUser('copyeditor2', 'twg_member')));
    }

    public function test_the_publication_director_sees_everything(): void
    {
        $this->assertCount(4, $this->refs($this->director));
        $this->assertSame(
            ['overdue' => 2, 'at_risk' => 1, 'approaching' => 0, 'awaiting_action' => 0, 'blocked' => 1],
            $this->query->counts($this->director)
        );
    }

    public function test_a_user_with_two_roles_sees_the_union(): void
    {
        $this->editor2->assignRole('author');
        $this->m1->update(['user_id' => $this->editor2->id]);

        $this->assertCount(4, $this->refs($this->editor2)); // m2 as editor + m1 as author
    }

    public function test_a_user_without_a_role_sees_nothing_not_everything(): void
    {
        $nobody = User::create([
            'first_name' => 'No', 'last_name' => 'Role', 'email' => 'nobody@manusight.test',
            'password' => Hash::make('Demo1234!'), 'email_verified_at' => now(),
        ]);

        $this->assertSame([], $this->refs($nobody));
        $this->assertSame(0, $this->query->total($nobody));
    }

    // ------------------------------------------------------------ exclusions

    public function test_completed_skipped_and_rejected_never_appear(): void
    {
        $this->scheduler->markCompleted($this->m1, 'peer_review', CarbonImmutable::parse('2026-10-10'));
        $this->setStatus($this->m1, 'peer_review', 'overdue'); // stale status on a finished stage
        $this->scheduler->skipStage($this->m1, 'revision');
        // The scheduler hooks re-run the monitor; pin the cached status this test is about.
        $this->setStatus($this->m1, 'production', 'blocked');

        $this->assertSame([$this->m1->id . ':production'], $this->refs($this->eic1));

        $this->m2->feedbacks()->create([
            'user_id' => $this->eic2->id, 'role_type' => 'eic', 'stage' => 'initial_assessment',
            'recommendation' => 'reject', 'remarks' => 'Out of scope.',
        ]);

        $this->assertSame([], $this->refs($this->eic2));
    }

    public function test_on_track_and_completed_statuses_are_not_counted(): void
    {
        $this->setStatus($this->m1, 'peer_review', 'on_track');
        $this->setStatus($this->m1, 'revision', 'completed');

        $this->assertSame(1, $this->query->total($this->eic1)); // only the blocked production stage
    }

    // ------------------------------------------------------------ drill-down page

    public function test_the_drill_down_lists_only_the_requested_category(): void
    {
        $this->withoutVite();

        $this->actingAs($this->eic1)->get(route('needs-attention.index', ['category' => 'overdue']))
            ->assertOk()
            ->assertSee($this->m1->reference_no)
            ->assertDontSee($this->m2->reference_no)
            ->assertSee('Overdue');

        $this->assertSame([$this->m1->id . ':peer_review'], $this->refs($this->eic1, 'overdue'));
        $this->assertSame([$this->m1->id . ':revision'], $this->refs($this->eic1, 'at_risk'));
    }

    public function test_the_drill_down_json_is_scoped_and_ordered_most_urgent_first(): void
    {
        $response = $this->actingAs($this->eic1)->getJson(route('needs-attention.index'))->assertOk();

        $response->assertJsonPath('counts.overdue', 1);
        $this->assertSame(['overdue', 'at_risk', 'blocked'], collect($response->json('items'))->pluck('status')->all());
        $this->assertSame([$this->m1->id], collect($response->json('items'))->pluck('manuscript_id')->unique()->values()->all());
    }

    public function test_an_unknown_category_is_a_404(): void
    {
        $this->actingAs($this->eic1)->get(route('needs-attention.index', ['category' => 'nonsense']))->assertNotFound();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('needs-attention.index'))->assertRedirect(route('login'));
    }

    // ------------------------------------------------------------ component and dashboards

    public function test_the_component_shows_the_five_counts_for_the_signed_in_user(): void
    {
        $this->actingAs($this->eic1);

        $view = $this->blade('<x-needs-attention />');

        $view->assertSee('Needs Attention');
        foreach (['Overdue', 'At Risk', 'Approaching', 'Awaiting Action', 'Blocked'] as $label) {
            $view->assertSee($label);
        }
        $view->assertSee('View all (3)');
    }

    public function test_every_role_dashboard_mounts_the_component(): void
    {
        foreach (['author', 'eic', 'editor', 'reviewer', 'twg', 'publication-director'] as $dashboard) {
            $this->assertStringContainsString(
                '<x-needs-attention />',
                file_get_contents(resource_path("views/{$dashboard}/dashboard.blade.php")),
                "{$dashboard} dashboard is missing the Needs Attention component."
            );
        }
    }

    // ------------------------------------------------------------ the unscoped EIC dashboard

    public function test_the_eic_dashboard_only_loads_manuscripts_of_their_own_journals(): void
    {
        $this->actingAs($this->eic1);

        $data = (new EicDashboardController)->index()->getData();

        $this->assertSame([$this->m1->id], $data['manuscripts']->pluck('id')->all());
        $this->assertSame([$this->m1->journal_id], array_values($data['eicJournalIds']));
    }
}
