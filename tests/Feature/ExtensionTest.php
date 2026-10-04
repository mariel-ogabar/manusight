<?php

namespace Tests\Feature;

use App\Enums\AlertType;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\ScheduleAlert;
use App\Models\ScheduleChangeRequest;
use App\Models\StageSchedule;
use App\Models\SubjectArea;
use App\Models\User;
use App\Models\WorkflowAuditLog;
use App\Services\TimelineScheduler;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Phase 5: author / reviewer extension requests, the TimelinePolicy and the
 * schedule_conflict alert. Baseline schedule (initialized 2026-10-01 with
 * durations 3, 14, 7, 5, 2):
 *   initial_assessment 10-01..10-03   peer_review 10-04..10-17
 *   revision           10-18..10-24   production  10-25..10-29
 */
class ExtensionTest extends TestCase
{
    use RefreshDatabase;

    private Manuscript $manuscript;
    private User $eic;
    private User $otherEic;
    private User $editor;
    private User $author;
    private User $reviewer;
    private User $otherReviewer;
    private TimelineScheduler $scheduler;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->seed(RoleSeeder::class);
        $this->scheduler = app(TimelineScheduler::class);

        $this->eic           = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $this->otherEic      = $this->makeUser('Omar', 'Eic', 'eic2@manusight.test', 'eic');
        $this->editor        = $this->makeUser('Edgar', 'Reyes', 'editor@manusight.test', 'editor');
        $this->author        = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');
        $this->reviewer      = $this->makeUser('Rina', 'Diaz', 'reviewer@manusight.test', 'reviewer');
        $this->otherReviewer = $this->makeUser('Rico', 'Tan', 'reviewer2@manusight.test', 'reviewer');

        $journal = Journal::create([
            'title' => 'Journal of Biology', 'abbreviation' => 'JOB-' . uniqid(), 'acronym' => 'JOB',
            'description' => 'Test journal.', 'ref_prefix' => 'JOB', 'ref_year' => (string) now()->year,
            'ref_digits' => 4, 'eic_id' => $this->eic->id, 'is_active' => true,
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
        $this->manuscript->reviewers()->attach($this->reviewer->id, ['round' => 1, 'status' => 'accepted']);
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

    private function row(string $stage): StageSchedule
    {
        return StageSchedule::where('manuscript_id', $this->manuscript->id)->where('stage', $stage)->firstOrFail();
    }

    private function ask(User $as, string $stage, int $days = 3, string $reason = 'Need more time')
    {
        return $this->actingAs($as)->postJson(
            route('extension-requests.store', $this->manuscript),
            ['stage' => $stage, 'days' => $days, 'reason' => $reason]
        );
    }

    private function approve(User $as, ScheduleChangeRequest $request, array $data = [])
    {
        return $this->actingAs($as)->postJson(
            route('eic.manuscripts.timeline.requests.approve', [$this->manuscript, $request]),
            $data
        );
    }

    private function audit(string $event)
    {
        return WorkflowAuditLog::where('manuscript_id', $this->manuscript->id)->where('event_type', $event);
    }

    // ------------------------------------------------------------ who may ask

    public function test_the_author_can_request_a_revision_extension_and_nothing_changes(): void
    {
        $before = StageSchedule::orderBy('position')->get()->toArray();

        $this->ask($this->author, 'revision', 4, 'Co-author unavailable')->assertCreated();

        $request = ScheduleChangeRequest::firstOrFail();
        $this->assertSame('extension', $request->type);
        $this->assertSame('pending', $request->status);
        $this->assertSame('author', $request->requested_by_role);
        $this->assertSame(4, $request->extension_days);
        $this->assertSame(7 + 4, $request->proposed_duration);
        $this->assertSame('2026-10-24', $request->previous_end_date->toDateString());
        $this->assertSame('2026-10-28', $request->new_end_date->toDateString());
        $this->assertSame($before, StageSchedule::orderBy('position')->get()->toArray());

        $this->assertSame(1, $this->audit('EXTENSION_REQUESTED')->count());
    }

    public function test_the_eic_gets_one_extension_alert(): void
    {
        $this->ask($this->author, 'revision')->assertCreated();

        $alert = ScheduleAlert::where('type', AlertType::EXTENSION_REQUESTED->value)->firstOrFail();
        $this->assertSame('revision', $alert->stage);
        $this->assertTrue($alert->recipients()->where('user_id', $this->eic->id)->exists());
    }

    public function test_a_reviewer_on_the_manuscript_can_request_a_review_extension(): void
    {
        $this->ask($this->reviewer, 'peer_review', 5)->assertCreated();

        $request = ScheduleChangeRequest::firstOrFail();
        $this->assertSame('reviewer', $request->requested_by_role);
        $this->assertSame(14 + 5, $request->proposed_duration);
    }

    public function test_only_the_right_person_can_ask_for_the_right_stage(): void
    {
        $this->ask($this->otherReviewer, 'peer_review')->assertForbidden();   // not on this manuscript
        $this->ask($this->author, 'peer_review')->assertForbidden();           // authors extend revision only
        $this->ask($this->reviewer, 'revision')->assertForbidden();            // reviewers extend peer review only
        $this->ask($this->editor, 'peer_review')->assertForbidden();           // editors use schedule-requests
        $this->ask($this->eic, 'revision')->assertForbidden();
        $this->ask($this->author, 'nonsense')->assertNotFound();

        $otherAuthor = $this->makeUser('Ana', 'Lopez', 'author2@manusight.test', 'author');
        $this->ask($otherAuthor, 'revision')->assertForbidden();               // not their manuscript

        $this->assertSame(0, ScheduleChangeRequest::count());
    }

    public function test_guests_cannot_request(): void
    {
        $this->postJson(route('extension-requests.store', $this->manuscript), [
            'stage' => 'revision', 'days' => 3, 'reason' => 'x',
        ])->assertUnauthorized();
    }

    public function test_invalid_requests_and_duplicates_are_rejected(): void
    {
        $this->ask($this->author, 'revision', 0)->assertStatus(422)->assertJsonValidationErrors('days');
        $this->ask($this->author, 'revision', 31)->assertStatus(422)->assertJsonValidationErrors('days');
        $this->ask($this->author, 'revision', 3, '')->assertStatus(422)->assertJsonValidationErrors('reason');

        $this->ask($this->author, 'revision')->assertCreated();
        $this->ask($this->author, 'revision')->assertStatus(422)->assertJsonValidationErrors('stage');
        $this->assertSame(1, ScheduleChangeRequest::count());
    }

    public function test_a_completed_stage_cannot_be_extended(): void
    {
        $this->scheduler->markCompleted($this->manuscript, 'peer_review', CarbonImmutable::parse('2026-10-10'));

        $this->ask($this->reviewer, 'peer_review')->assertStatus(422)->assertJsonValidationErrors('stage');
    }

    // ------------------------------------------------------------ the decision

    public function test_approval_extends_the_stage_keeps_the_original_deadline_and_cascades(): void
    {
        $originalEnd = $this->row('peer_review')->original_scheduled_end_date?->toDateString();
        $this->ask($this->reviewer, 'peer_review', 3, 'Second reviewer withdrew')->assertCreated();
        $request = ScheduleChangeRequest::firstOrFail();

        $this->approve($this->eic, $request, ['decision_note' => 'Okay'])->assertOk();

        $peerReview = $this->row('peer_review');
        $this->assertSame(17, $peerReview->scheduled_duration);
        $this->assertSame('2026-10-20', $peerReview->scheduled_end_date->toDateString());
        $this->assertSame($originalEnd, $peerReview->original_scheduled_end_date?->toDateString());
        $this->assertSame('2026-10-28', $this->row('production')->scheduled_start_date->toDateString());

        $request->refresh();
        $this->assertSame('approved', $request->status);
        $this->assertSame($this->eic->id, $request->decided_by);

        $log = $this->audit('EXTENSION_APPROVED')->firstOrFail();
        $this->assertSame($this->eic->id, $log->performed_by);
        $this->assertSame('peer_review', $log->stage);
        $this->assertSame(1, $this->audit('EXTENSION_REQUESTED')->count());

        // The EIC's "extension requested" alert is closed by the decision.
        $this->assertSame(0, ScheduleAlert::where('type', AlertType::EXTENSION_REQUESTED->value)->unresolved()->count());
    }

    public function test_rejection_changes_nothing_and_is_audited(): void
    {
        $this->ask($this->author, 'revision', 3)->assertCreated();
        $request = ScheduleChangeRequest::firstOrFail();
        $before = StageSchedule::orderBy('position')->get()->toArray();

        $this->actingAs($this->eic)->postJson(
            route('eic.manuscripts.timeline.requests.decline', [$this->manuscript, $request]),
            ['decision_note' => 'Deadline stands']
        )->assertOk();

        $this->assertSame('declined', $request->fresh()->status);
        $this->assertSame($before, StageSchedule::orderBy('position')->get()->toArray());
        $this->assertSame(1, $this->audit('EXTENSION_REJECTED')->count());
        $this->assertSame(0, $this->audit('EXTENSION_APPROVED')->count());
        $this->assertSame(0, ScheduleAlert::where('type', AlertType::EXTENSION_REQUESTED->value)->unresolved()->count());
    }

    public function test_a_locked_downstream_stage_needs_a_resolution_and_nothing_is_saved_until_then(): void
    {
        $this->scheduler->lock($this->manuscript, 'production', $this->eic);
        $this->ask($this->reviewer, 'peer_review', 3)->assertCreated();
        $request = ScheduleChangeRequest::firstOrFail();
        $before = $this->row('peer_review')->scheduled_end_date->toDateString();

        $this->approve($this->eic, $request)->assertStatus(409);

        $this->assertSame('pending', $request->fresh()->status);
        $this->assertSame($before, $this->row('peer_review')->scheduled_end_date->toDateString());
        $this->assertSame(0, $this->audit('EXTENSION_APPROVED')->count());

        $this->approve($this->eic, $request, ['resolution' => TimelineScheduler::RESOLUTION_UNLOCK_AND_SHIFT])->assertOk();

        $this->assertSame('approved', $request->fresh()->status);
        $this->assertSame(1, $this->audit('EXTENSION_APPROVED')->count());
    }

    // ------------------------------------------------------------ the policy

    public function test_only_the_journals_own_eic_can_decide_or_adjust(): void
    {
        $this->ask($this->author, 'revision')->assertCreated();
        $request = ScheduleChangeRequest::firstOrFail();

        $this->approve($this->otherEic, $request)->assertForbidden();
        $this->assertSame('pending', $request->fresh()->status);

        $this->actingAs($this->otherEic)->postJson(
            route('eic.manuscripts.timeline.adjust', [$this->manuscript, 'revision']),
            ['duration' => 9]
        )->assertForbidden();

        $this->assertTrue($this->eic->can('adjustTimeline', $this->manuscript));
        $this->assertTrue($this->eic->can('decideRequest', $this->manuscript));
        $this->assertFalse($this->otherEic->can('adjustTimeline', $this->manuscript));
        $this->assertFalse($this->editor->can('adjustTimeline', $this->manuscript));
    }

    // ------------------------------------------------------------ conflict alerts

    public function test_an_automatic_relayout_that_hits_a_locked_stage_alerts_the_eic_once(): void
    {
        $this->scheduler->lock($this->manuscript, 'production', $this->eic);

        // Peer review finishes very late, pushing Revision into the locked Production window.
        $this->scheduler->markCompleted($this->manuscript, 'peer_review', CarbonImmutable::parse('2026-10-30'));

        $alert = ScheduleAlert::where('type', AlertType::SCHEDULE_CONFLICT->value)->firstOrFail();
        $this->assertSame('production', $alert->stage);
        $this->assertTrue($alert->recipients()->where('user_id', $this->eic->id)->exists());
        $this->assertSame('urgent', $alert->priority);

        // The same overlap again does not create a second alert.
        $this->scheduler->skipStage($this->manuscript, 'publication');
        $this->assertSame(1, ScheduleAlert::where('type', AlertType::SCHEDULE_CONFLICT->value)->count());
    }

    public function test_the_conflict_alert_closes_when_a_later_relayout_is_clean(): void
    {
        $this->scheduler->lock($this->manuscript, 'production', $this->eic);
        $this->scheduler->markCompleted($this->manuscript, 'peer_review', CarbonImmutable::parse('2026-10-30'));
        $this->assertSame(1, ScheduleAlert::where('type', AlertType::SCHEDULE_CONFLICT->value)->unresolved()->count());

        $this->scheduler->unlock($this->manuscript, 'production', $this->eic);
        $this->scheduler->skipStage($this->manuscript, 'revision');

        $this->assertSame(0, ScheduleAlert::where('type', AlertType::SCHEDULE_CONFLICT->value)->unresolved()->count());
    }

    public function test_a_clean_relayout_raises_no_conflict_alert(): void
    {
        $this->scheduler->markCompleted($this->manuscript, 'initial_assessment', CarbonImmutable::parse('2026-10-03'));

        $this->assertSame(0, ScheduleAlert::where('type', AlertType::SCHEDULE_CONFLICT->value)->count());
    }
}
