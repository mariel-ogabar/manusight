<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\ScheduleAdjustment;
use App\Models\ScheduleChangeRequest;
use App\Models\StageSchedule;
use App\Models\SubjectArea;
use App\Models\User;
use App\Notifications\ManuscriptNotification;
use App\Services\TimelineScheduler;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Phase 6: creating schedule change requests. Approving and declining are
 * covered by TimelineControllerTest; the modal's request UI is checked here.
 */
class ScheduleChangeRequestTest extends TestCase
{
    use RefreshDatabase;

    private Manuscript $manuscript;
    private User $eic;
    private User $editor;
    private User $otherEditor;
    private User $twg;
    private User $director;
    private User $reviewer;
    private User $author;
    private TimelineScheduler $scheduler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->scheduler = app(TimelineScheduler::class);

        $this->eic         = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $this->editor      = $this->makeUser('Edgar', 'Reyes', 'editor@manusight.test', 'editor');
        $this->otherEditor = $this->makeUser('Olga', 'Santos', 'editor2@manusight.test', 'editor');
        $this->twg         = $this->makeUser('Tess', 'Lim', 'twg@manusight.test', 'twg_coordinator');
        $this->director    = $this->makeUser('Dino', 'Perez', 'pd@manusight.test', 'publication_director');
        $this->reviewer    = $this->makeUser('Rina', 'Diaz', 'reviewer@manusight.test', 'reviewer');
        $this->author      = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $journal = Journal::create([
            'title' => 'Journal of Biology', 'abbreviation' => 'JOB-' . uniqid(), 'acronym' => 'JOB',
            'description' => 'Test journal.', 'ref_prefix' => 'JOB', 'ref_year' => (string) now()->year,
            'ref_digits' => 4, 'eic_id' => $this->eic->id, 'twg_coordinator_id' => $this->twg->id, 'is_active' => true,
        ]);

        $this->manuscript = Manuscript::create([
            'user_id' => $this->author->id, 'journal_id' => $journal->id, 'reference_no' => 'JOB-' . uniqid(),
            'title' => 'A Study on Something Biological', 'abstract' => 'Test abstract.',
            'subject_area_id' => SubjectArea::create(['name' => 'Biology'])->id, 'page_count' => 10,
            'stage' => 'peer_review', 'assigned_editor_id' => $this->editor->id,
        ]);

        foreach (array_keys(StageSchedule::STAGES) as $i => $stage) {
            MlPrediction::create([
                'manuscript_id' => $this->manuscript->id, 'stage' => $stage, 'model_version' => 'test_v1',
                'predicted_days' => [3, 14, 7, 5, 2][$i], 'predicted_at' => now(),
            ]);
        }

        $this->scheduler->initialize($this->manuscript, CarbonImmutable::parse('2026-10-01'));
    }

    private function makeUser(string $first, string $last, string $email, string $role): User
    {
        $user = User::create([
            'first_name' => $first, 'last_name' => $last, 'email' => $email,
            'password' => Hash::make('Demo1234!'), 'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function request(User $as, array $data)
    {
        return $this->actingAs($as)->postJson(route('schedule-requests.store', $this->manuscript), $data);
    }

    private function valid(string $stage = 'peer_review', int $days = 20): array
    {
        return ['stage' => $stage, 'proposed_duration' => $days, 'reason' => 'Second reviewer withdrew'];
    }

    public function test_an_assigned_editor_request_is_stored_pending_and_changes_nothing(): void
    {
        Notification::fake();
        $before = StageSchedule::orderBy('position')->get()->toArray();

        $this->request($this->editor, $this->valid())->assertCreated();

        $row = ScheduleChangeRequest::firstOrFail();
        $this->assertSame('pending', $row->status);
        $this->assertSame($this->editor->id, $row->requested_by);
        $this->assertSame(20, $row->proposed_duration);
        $this->assertSame($before, StageSchedule::orderBy('position')->get()->toArray());
        $this->assertSame(0, ScheduleAdjustment::where('action', 'manual_adjust')->count());
    }

    public function test_the_eic_is_notified_when_a_request_is_created(): void
    {
        Notification::fake();

        $this->request($this->editor, $this->valid())->assertCreated();

        Notification::assertSentTo($this->eic, ManuscriptNotification::class, fn ($n) => str_contains($n->message, 'Peer Review') && str_contains($n->message, '20 days'));
        Notification::assertNotSentTo($this->editor, ManuscriptNotification::class);
    }

    public function test_each_role_can_request_only_the_stages_it_works_on(): void
    {
        Notification::fake();

        $this->request($this->editor, $this->valid('revision', 9))->assertCreated();
        $this->request($this->twg, $this->valid('production', 8))->assertCreated();
        $this->request($this->director, $this->valid('publication', 4))->assertCreated();

        $this->request($this->editor, $this->valid('production', 8))->assertForbidden();
        $this->request($this->editor, $this->valid('initial_assessment', 5))->assertForbidden();
        $this->request($this->twg, $this->valid('peer_review', 20))->assertForbidden();
        $this->request($this->director, $this->valid('production', 8))->assertForbidden();
    }

    public function test_an_editor_not_assigned_to_the_manuscript_is_forbidden(): void
    {
        $this->request($this->otherEditor, $this->valid())->assertForbidden();
        $this->assertSame(0, ScheduleChangeRequest::count());
    }

    public function test_a_twg_coordinator_of_another_journal_is_forbidden(): void
    {
        $this->manuscript->journal->update(['twg_coordinator_id' => null]);

        $this->request($this->twg, $this->valid('production', 8))->assertForbidden();
    }

    public function test_eic_reviewer_and_author_cannot_create_requests(): void
    {
        foreach ([$this->eic, $this->reviewer, $this->author] as $user) {
            $this->request($user, $this->valid())->assertForbidden();
        }
        $this->assertSame(0, ScheduleChangeRequest::count());
    }

    public function test_guests_cannot_create_requests(): void
    {
        $this->postJson(route('schedule-requests.store', $this->manuscript), $this->valid())->assertUnauthorized();
    }

    #[DataProvider('invalidPayloads')]
    public function test_invalid_requests_are_rejected(array $override, string $field): void
    {
        $this->request($this->editor, array_merge($this->valid(), $override))->assertStatus(422)->assertJsonValidationErrors($field);
        $this->assertSame(0, ScheduleChangeRequest::count());
    }

    public static function invalidPayloads(): array
    {
        return [
            'no reason'      => [['reason' => ''], 'reason'],
            'long reason'    => [['reason' => str_repeat('a', 256)], 'reason'],
            'zero days'      => [['proposed_duration' => 0], 'proposed_duration'],
            'too many days'  => [['proposed_duration' => 366], 'proposed_duration'],
            'fractional'     => [['proposed_duration' => 2.5], 'proposed_duration'],
            'same as now'    => [['proposed_duration' => 14], 'proposed_duration'],
        ];
    }

    public function test_an_unknown_stage_is_a_404(): void
    {
        $this->request($this->editor, $this->valid('typesetting'))->assertNotFound();
    }

    public function test_a_completed_or_skipped_stage_cannot_be_requested(): void
    {
        $this->scheduler->markStarted($this->manuscript, 'peer_review', CarbonImmutable::parse('2026-10-04'));
        $this->scheduler->markCompleted($this->manuscript, 'peer_review', CarbonImmutable::parse('2026-10-17'), 13);
        $this->request($this->editor, $this->valid())->assertStatus(422)->assertJsonValidationErrors('stage');

        $this->scheduler->skipStage($this->manuscript, 'revision');
        $this->request($this->editor, $this->valid('revision', 9))->assertStatus(422)->assertJsonValidationErrors('stage');
    }

    public function test_only_one_pending_request_per_stage_until_it_is_decided(): void
    {
        Notification::fake();

        $this->request($this->editor, $this->valid())->assertCreated();
        $this->request($this->editor, $this->valid('peer_review', 25))->assertStatus(422)->assertJsonValidationErrors('stage');
        $this->assertSame(1, ScheduleChangeRequest::count());

        // A different stage is independent.
        $this->request($this->editor, $this->valid('revision', 9))->assertCreated();

        // After the EIC declines, the stage is open again.
        $this->actingAs($this->eic)
            ->postJson(route('eic.manuscripts.timeline.requests.decline', [$this->manuscript, ScheduleChangeRequest::where('stage', 'peer_review')->first()]))
            ->assertOk();
        $this->request($this->editor, $this->valid('peer_review', 25))->assertCreated();
    }

    public function test_a_plain_form_post_redirects_back(): void
    {
        Notification::fake();

        $this->actingAs($this->editor)
            ->from('/somewhere')
            ->post(route('schedule-requests.store', $this->manuscript), $this->valid())
            ->assertRedirect('/somewhere')
            ->assertSessionHas('success');
    }

    public function test_an_approved_request_cascades_with_the_requesters_reason(): void
    {
        Notification::fake();
        $this->request($this->editor, $this->valid('peer_review', 18))->assertCreated();

        $this->actingAs($this->eic)
            ->postJson(route('eic.manuscripts.timeline.requests.approve', [$this->manuscript, ScheduleChangeRequest::firstOrFail()]))
            ->assertOk();

        $this->assertSame(18, StageSchedule::where('stage', 'peer_review')->firstOrFail()->scheduled_duration);
        $audit = ScheduleAdjustment::where('action', ScheduleAdjustment::ACTION_REQUEST_APPROVED)->firstOrFail();
        $this->assertSame('Second reviewer withdrew', $audit->reason);
        $this->assertSame('approved', ScheduleChangeRequest::firstOrFail()->status);
    }

    // ---- modal ---------------------------------------------------------

    private function render(Authenticatable $as)
    {
        return $this->actingAs($as)->blade('<x-timeline-estimation-modal :manuscript="$manuscript" />', ['manuscript' => $this->manuscript->fresh()]);
    }

    public function test_the_request_button_shows_only_on_the_users_own_stages(): void
    {
        $this->render($this->editor)->assertSee('Request change')->assertSee('timelineRequest')->assertSee('Send request');
        $this->render($this->twg)->assertSee('Request change');

        foreach ([$this->otherEditor, $this->reviewer, $this->author, $this->eic] as $user) {
            $this->render($user)->assertDontSee('Request change')->assertDontSee('Send request');
        }
    }

    public function test_a_pending_request_shows_a_badge_and_hides_the_button_for_that_stage(): void
    {
        Notification::fake();
        $this->request($this->editor, $this->valid('peer_review', 20))->assertCreated();
        $this->request($this->editor, $this->valid('revision', 9))->assertCreated();

        // Both of the editor's stages are now pending, so no button is left.
        $this->render($this->editor)->assertSee('Change requested: 20 d')->assertDontSee('Request change');
        $this->render($this->eic)->assertSee('Change requested: 20 d');
        $this->render($this->author)->assertDontSee('Change requested');
    }
}
