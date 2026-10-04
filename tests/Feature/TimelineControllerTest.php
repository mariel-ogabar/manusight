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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Phase 4: Eic\TimelineController and its routes. Scheduling rules are
 * covered by TimelineSchedulerTest; this checks authorization, validation,
 * and that each route reaches the scheduler and shapes the response.
 */
class TimelineControllerTest extends TestCase
{
    use RefreshDatabase;

    private Manuscript $manuscript;
    private Journal $journal;
    private User $eic;
    private User $otherEic;
    private User $editor;
    private User $author;
    private TimelineScheduler $scheduler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->scheduler = app(TimelineScheduler::class);

        $this->eic      = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $this->otherEic = $this->makeUser('Omar', 'Eico', 'othereic@manusight.test', 'eic');
        $this->editor   = $this->makeUser('Edgar', 'Reyes', 'editor@manusight.test', 'editor');
        $this->author   = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $this->journal = Journal::create([
            'title' => 'Journal of Biology',
            'abbreviation' => 'JOB-' . uniqid(),
            'acronym' => 'JOB',
            'description' => 'Test journal.',
            'ref_prefix' => 'JOB',
            'ref_year' => (string) now()->year,
            'ref_digits' => 4,
            'eic_id' => $this->eic->id,
            'is_active' => true,
        ]);

        $this->manuscript = Manuscript::create([
            'user_id' => $this->author->id,
            'journal_id' => $this->journal->id,
            'reference_no' => 'JOB-' . uniqid(),
            'title' => 'A Study on Something Biological',
            'abstract' => 'Test abstract.',
            'subject_area_id' => SubjectArea::create(['name' => 'Biology'])->id,
            'page_count' => 10,
            'stage' => 'peer_review',
        ]);

        foreach (array_keys(StageSchedule::STAGES) as $i => $stage) {
            MlPrediction::create([
                'manuscript_id' => $this->manuscript->id,
                'stage' => $stage,
                'model_version' => 'test_v1',
                'predicted_days' => [3, 14, 7, 5, 2][$i],
                'predicted_at' => now(),
            ]);
        }

        $this->scheduler->initialize($this->manuscript, CarbonImmutable::parse('2026-10-01'));
    }

    private function makeUser(string $first, string $last, string $email, string $role): User
    {
        $user = User::create([
            'first_name' => $first,
            'last_name' => $last,
            'email' => $email,
            'password' => Hash::make('Demo1234!'),
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function row(string $stage): StageSchedule
    {
        return StageSchedule::where('manuscript_id', $this->manuscript->id)->where('stage', $stage)->firstOrFail();
    }

    private function url(string $action, string $stage = 'peer_review'): string
    {
        return route("eic.manuscripts.timeline.{$action}", [$this->manuscript, $stage]);
    }

    /** @return array<string, string> stage => "Y-m-d..Y-m-d" */
    private function dates(): array
    {
        return StageSchedule::where('manuscript_id', $this->manuscript->id)
            ->orderBy('position')->get()
            ->mapWithKeys(fn ($r) => [$r->stage => $r->scheduled_start_date->toDateString() . '..' . $r->scheduled_end_date->toDateString()])
            ->all();
    }

    private function auditCount(?string $action = null): int
    {
        return ScheduleAdjustment::where('manuscript_id', $this->manuscript->id)
            ->when($action, fn ($q) => $q->where('action', $action))
            ->count();
    }

    private function makeRequest(User $requester, string $stage = 'peer_review', int $days = 18): ScheduleChangeRequest
    {
        return ScheduleChangeRequest::create([
            'manuscript_id' => $this->manuscript->id,
            'stage' => $stage,
            'requested_by' => $requester->id,
            'proposed_duration' => $days,
            'reason' => 'Reviewers are slow to respond',
            'status' => ScheduleChangeRequest::STATUS_PENDING,
        ]);
    }

    // ------------------------------------------------------------------
    // Authorization
    // ------------------------------------------------------------------

    public function test_only_the_journals_own_eic_can_mutate(): void
    {
        $before = $this->dates();

        foreach ([$this->otherEic, $this->editor, $this->author] as $user) {
            $this->actingAs($user)->postJson($this->url('adjust'), ['duration' => 18])->assertForbidden();
            $this->actingAs($user)->postJson($this->url('lock'))->assertForbidden();
            $this->actingAs($user)->postJson($this->url('unlock'))->assertForbidden();
            $this->actingAs($user)->postJson($this->url('apply-ml'))->assertForbidden();
            $this->actingAs($user)->postJson($this->url('keep'))->assertForbidden();
            $this->actingAs($user)->getJson($this->url('preview') . '?duration=18')->assertForbidden();
        }

        $this->assertSame($before, $this->dates());
        $this->assertFalse($this->row('peer_review')->is_locked);
        $this->assertSame(0, $this->auditCount());
    }

    public function test_guests_cannot_reach_the_routes(): void
    {
        $this->postJson($this->url('adjust'), ['duration' => 18])->assertUnauthorized();
        $this->assertSame(0, $this->auditCount());
    }

    public function test_another_eic_cannot_decide_a_change_request(): void
    {
        $request = $this->makeRequest($this->editor);

        $approve = route('eic.manuscripts.timeline.requests.approve', [$this->manuscript, $request]);
        $decline = route('eic.manuscripts.timeline.requests.decline', [$this->manuscript, $request]);

        $this->actingAs($this->otherEic)->postJson($approve)->assertForbidden();
        $this->actingAs($this->editor)->postJson($decline)->assertForbidden();

        $this->assertSame('pending', $request->fresh()->status);
        $this->assertSame(14, $this->row('peer_review')->scheduled_duration);
    }

    public function test_an_unknown_stage_is_a_404(): void
    {
        $this->actingAs($this->eic)
            ->postJson(route('eic.manuscripts.timeline.adjust', [$this->manuscript, 'twg_endorsement']), ['duration' => 5])
            ->assertNotFound();
    }

    // ------------------------------------------------------------------
    // Adjust / preview
    // ------------------------------------------------------------------

    public function test_eic_adjusts_peer_review_and_the_cascade_matches_the_spec(): void
    {
        $response = $this->actingAs($this->eic)->postJson($this->url('adjust'), [
            'duration' => 18,
            'reason' => 'Reviewer needs more time',
        ]);

        $response->assertOk()->assertJsonPath('applied', true);

        $this->assertSame([
            'initial_assessment' => '2026-10-01..2026-10-03',
            'peer_review'        => '2026-10-04..2026-10-21',
            'revision'           => '2026-10-22..2026-10-28',
            'production'         => '2026-10-29..2026-11-02',
            'publication'        => '2026-11-03..2026-11-04',
        ], $this->dates());

        $audit = ScheduleAdjustment::where('action', 'manual_adjust')->firstOrFail();
        $this->assertSame($this->eic->id, $audit->user_id);
        $this->assertSame('Reviewer needs more time', $audit->reason);

        // The ML estimate is untouched.
        $this->assertEquals(14, $this->row('peer_review')->ml_estimated_duration);
        $this->assertEquals(14, MlPrediction::where('manuscript_id', $this->manuscript->id)->where('stage', 'peer_review')->value('predicted_days'));
    }

    public function test_adjust_accepts_an_end_date_instead_of_a_duration(): void
    {
        $this->actingAs($this->eic)
            ->postJson($this->url('adjust'), ['end_date' => '2026-10-21'])
            ->assertOk();

        $this->assertSame(18, $this->row('peer_review')->scheduled_duration);
    }

    public function test_a_plain_form_post_redirects_back_with_success(): void
    {
        $this->actingAs($this->eic)
            ->from('/somewhere')
            ->post($this->url('adjust'), ['duration' => 18])
            ->assertRedirect('/somewhere')
            ->assertSessionHas('success');

        $this->assertSame(18, $this->row('peer_review')->scheduled_duration);
    }

    public function test_preview_returns_the_cascade_and_saves_nothing(): void
    {
        $before = $this->dates();

        $response = $this->actingAs($this->eic)->getJson($this->url('preview') . '?duration=18');

        $response->assertOk()
            ->assertJsonPath('applied', false)
            ->assertJsonPath('needs_resolution', false);

        $stages = collect($response->json('changes'))->pluck('stage')->all();
        $this->assertSame(['peer_review', 'revision', 'production', 'publication'], $stages);

        $this->assertSame($before, $this->dates());
        $this->assertSame(0, $this->auditCount());
    }

    #[DataProvider('invalidDurations')]
    public function test_invalid_durations_are_rejected(mixed $duration): void
    {
        $this->actingAs($this->eic)
            ->postJson($this->url('adjust'), ['duration' => $duration])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('duration');

        $this->assertSame(14, $this->row('peer_review')->scheduled_duration);
    }

    public static function invalidDurations(): array
    {
        return [
            'zero'       => [0],
            'negative'   => [-3],
            'too large'  => [366],
            'fractional' => [4.5],
            'text'       => ['abc'],
        ];
    }

    public function test_duration_or_end_date_is_required_and_reason_is_capped(): void
    {
        $this->actingAs($this->eic)->postJson($this->url('adjust'), [])->assertUnprocessable();

        $this->actingAs($this->eic)
            ->postJson($this->url('adjust'), ['duration' => 18, 'reason' => str_repeat('x', 256)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');
    }

    public function test_a_completed_stage_cannot_be_edited(): void
    {
        $this->scheduler->markStarted($this->manuscript, 'initial_assessment', CarbonImmutable::parse('2026-10-01'));
        $this->scheduler->markCompleted($this->manuscript, 'initial_assessment', CarbonImmutable::parse('2026-10-03'), 2.0);

        $this->actingAs($this->eic)
            ->postJson($this->url('adjust', 'initial_assessment'), ['duration' => 5])
            ->assertUnprocessable();

        $this->assertSame(3, $this->row('initial_assessment')->scheduled_duration);
    }

    // ------------------------------------------------------------------
    // Locked-stage conflicts
    // ------------------------------------------------------------------

    private function lockRevision(): void
    {
        $this->actingAs($this->eic)->postJson($this->url('lock', 'revision'), ['reason' => 'Fixed with the reviewers'])->assertOk();
    }

    public function test_a_locked_conflict_returns_409_and_saves_nothing(): void
    {
        $this->lockRevision();
        $before = $this->dates();
        $auditBefore = $this->auditCount();

        $response = $this->actingAs($this->eic)->postJson($this->url('adjust'), ['duration' => 18]);

        $response->assertStatus(409)
            ->assertJsonPath('needs_resolution', true)
            ->assertJsonPath('applied', false)
            ->assertJsonPath('conflicts.0.stage', 'revision');

        $this->assertSame($before, $this->dates());
        $this->assertSame(14, $this->row('peer_review')->scheduled_duration);
        $this->assertSame($auditBefore, $this->auditCount());
    }

    public function test_unlock_and_shift_moves_and_unlocks_the_locked_stage(): void
    {
        $this->lockRevision();

        $this->actingAs($this->eic)
            ->postJson($this->url('adjust'), ['duration' => 18, 'resolution' => 'unlock_and_shift'])
            ->assertOk()
            ->assertJsonPath('applied', true);

        $this->assertFalse($this->row('revision')->is_locked);
        $this->assertSame('2026-10-22', $this->row('revision')->scheduled_start_date->toDateString());
    }

    public function test_keep_locked_leaves_the_locked_stage_where_it_is(): void
    {
        $this->lockRevision();

        $this->actingAs($this->eic)
            ->postJson($this->url('adjust'), ['duration' => 18, 'resolution' => 'keep_locked'])
            ->assertOk();

        $this->assertTrue($this->row('revision')->is_locked);
        $this->assertSame('2026-10-18', $this->row('revision')->scheduled_start_date->toDateString());
        $this->assertSame(18, $this->row('peer_review')->scheduled_duration);
    }

    public function test_an_unknown_resolution_is_rejected(): void
    {
        $this->actingAs($this->eic)
            ->postJson($this->url('adjust'), ['duration' => 18, 'resolution' => 'shove_it'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('resolution');
    }

    // ------------------------------------------------------------------
    // Lock / unlock / apply-ml / keep
    // ------------------------------------------------------------------

    public function test_lock_and_unlock_toggle_the_stage_and_write_audit_rows(): void
    {
        $this->actingAs($this->eic)->postJson($this->url('lock'))->assertOk();
        $this->assertTrue($this->row('peer_review')->is_locked);
        $this->assertSame(1, $this->auditCount('lock'));

        $this->actingAs($this->eic)->postJson($this->url('unlock'))->assertOk();
        $this->assertFalse($this->row('peer_review')->is_locked);
        $this->assertSame(1, $this->auditCount('unlock'));
    }

    public function test_a_locked_stage_cannot_be_adjusted_until_unlocked(): void
    {
        $this->actingAs($this->eic)->postJson($this->url('lock'))->assertOk();

        $this->actingAs($this->eic)->postJson($this->url('adjust'), ['duration' => 18])->assertUnprocessable();

        $this->assertSame(14, $this->row('peer_review')->scheduled_duration);
    }

    private function pendingMlUpdate(float $newMl = 11): void
    {
        $this->row('peer_review')->update([
            'previous_ml_estimated_duration' => 14,
            'ml_estimated_duration' => $newMl,
            'ml_update_pending' => true,
        ]);
    }

    public function test_apply_ml_sets_the_scheduled_duration_to_the_new_estimate(): void
    {
        $this->pendingMlUpdate(11);

        $this->actingAs($this->eic)->postJson($this->url('apply-ml'))->assertOk();

        $row = $this->row('peer_review');
        $this->assertSame(11, $row->scheduled_duration);
        $this->assertEquals(11, $row->ml_estimated_duration);
        $this->assertFalse($row->ml_update_pending);
        $this->assertSame(1, $this->auditCount('apply_ml'));
    }

    public function test_keep_leaves_the_schedule_and_keeps_the_new_estimate(): void
    {
        $this->pendingMlUpdate(11);
        $before = $this->dates();

        $this->actingAs($this->eic)->postJson($this->url('keep'), ['reason' => 'Reviewers are slow'])->assertOk();

        $row = $this->row('peer_review');
        $this->assertSame(14, $row->scheduled_duration);
        $this->assertEquals(11, $row->ml_estimated_duration);
        $this->assertFalse($row->ml_update_pending);
        $this->assertSame($before, $this->dates());
        $this->assertSame(1, $this->auditCount('keep_schedule'));
    }

    public function test_apply_and_keep_without_a_pending_update_are_rejected(): void
    {
        $this->actingAs($this->eic)->postJson($this->url('apply-ml'))->assertUnprocessable();
        $this->actingAs($this->eic)->postJson($this->url('keep'))->assertUnprocessable();
        $this->assertSame(0, $this->auditCount());
    }

    // ------------------------------------------------------------------
    // Change requests
    // ------------------------------------------------------------------

    public function test_approving_a_request_cascades_and_records_the_requesters_reason(): void
    {
        Notification::fake();
        $request = $this->makeRequest($this->editor, 'peer_review', 18);

        $this->actingAs($this->eic)
            ->postJson(route('eic.manuscripts.timeline.requests.approve', [$this->manuscript, $request]), ['decision_note' => 'OK'])
            ->assertOk();

        $this->assertSame(18, $this->row('peer_review')->scheduled_duration);
        $this->assertSame('2026-10-22', $this->row('revision')->scheduled_start_date->toDateString());

        $audit = ScheduleAdjustment::where('action', 'request_approved')->firstOrFail();
        $this->assertSame('peer_review', $audit->stage);
        $this->assertSame('Reviewers are slow to respond', $audit->reason);
        $this->assertSame($this->eic->id, $audit->user_id);

        $request->refresh();
        $this->assertSame('approved', $request->status);
        $this->assertSame($this->eic->id, $request->decided_by);
        $this->assertNotNull($request->decided_at);
        $this->assertSame('OK', $request->decision_note);

        Notification::assertSentTo($this->editor, ManuscriptNotification::class);
    }

    public function test_a_request_blocked_by_a_locked_stage_stays_pending_until_resolved(): void
    {
        Notification::fake();
        $this->lockRevision();
        $request = $this->makeRequest($this->editor, 'peer_review', 18);
        $approve = route('eic.manuscripts.timeline.requests.approve', [$this->manuscript, $request]);

        $this->actingAs($this->eic)->postJson($approve)->assertStatus(409);

        $this->assertSame('pending', $request->fresh()->status);
        $this->assertSame(14, $this->row('peer_review')->scheduled_duration);
        $this->assertSame(0, $this->auditCount('request_approved'));
        Notification::assertNothingSent();

        $this->actingAs($this->eic)->postJson($approve, ['resolution' => 'unlock_and_shift'])->assertOk();

        $this->assertSame('approved', $request->fresh()->status);
        $this->assertSame(18, $this->row('peer_review')->scheduled_duration);
    }

    public function test_declining_a_request_changes_nothing_in_the_schedule(): void
    {
        Notification::fake();
        $request = $this->makeRequest($this->editor);
        $before = $this->dates();

        $this->actingAs($this->eic)
            ->postJson(route('eic.manuscripts.timeline.requests.decline', [$this->manuscript, $request]), ['decision_note' => 'Not now'])
            ->assertOk();

        $request->refresh();
        $this->assertSame('declined', $request->status);
        $this->assertSame('Not now', $request->decision_note);
        $this->assertSame($before, $this->dates());
        $this->assertSame(14, $this->row('peer_review')->scheduled_duration);
        $this->assertSame(0, $this->auditCount());
        Notification::assertSentTo($this->editor, ManuscriptNotification::class);
    }

    public function test_a_decided_request_cannot_be_decided_again(): void
    {
        $request = $this->makeRequest($this->editor);
        $request->update(['status' => 'declined']);

        $this->actingAs($this->eic)
            ->postJson(route('eic.manuscripts.timeline.requests.approve', [$this->manuscript, $request]))
            ->assertUnprocessable();

        $this->assertSame(14, $this->row('peer_review')->scheduled_duration);
    }

    public function test_a_request_from_another_manuscript_is_not_found(): void
    {
        $other = Manuscript::create([
            'user_id' => $this->author->id,
            'journal_id' => $this->journal->id,
            'reference_no' => 'JOB-' . uniqid(),
            'title' => 'Another Study',
            'abstract' => 'Test abstract.',
            'page_count' => 10,
            'stage' => 'peer_review',
        ]);

        $request = ScheduleChangeRequest::create([
            'manuscript_id' => $other->id,
            'stage' => 'peer_review',
            'requested_by' => $this->editor->id,
            'proposed_duration' => 30,
            'reason' => 'Because',
            'status' => 'pending',
        ]);

        $this->actingAs($this->eic)
            ->postJson(route('eic.manuscripts.timeline.requests.approve', [$this->manuscript, $request]))
            ->assertNotFound();

        $this->assertSame('pending', $request->fresh()->status);
    }
}
