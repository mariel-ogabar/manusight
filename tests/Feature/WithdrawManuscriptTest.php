<?php

namespace Tests\Feature;

use App\Enums\AuditEvent;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\SubjectArea;
use App\Models\User;
use App\Models\WorkflowAuditLog;
use App\Notifications\ManuscriptNotification;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** UC28 Withdraw Manuscript. */
class WithdrawManuscriptTest extends TestCase
{
    use RefreshDatabase;

    private User $author;
    private User $eic;
    private User $editor;
    private User $reviewer;
    private Manuscript $manuscript;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $make = fn (string $first, string $role) => tap(User::create([
            'first_name' => $first, 'last_name' => 'Test', 'email' => strtolower($first) . '@manusight.test',
            'password' => Hash::make('Demo1234!'), 'email_verified_at' => now(),
        ]), fn (User $u) => $u->assignRole($role));

        $this->author   = $make('Andres', 'author');
        $this->eic      = $make('Elena', 'eic');
        $this->editor   = $make('Edgar', 'editor');
        $this->reviewer = $make('Rita', 'reviewer');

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

        DB::table('manuscript_reviewer')->insert([
            ['manuscript_id' => $this->manuscript->id, 'reviewer_id' => $this->reviewer->id, 'status' => 'invited'],
        ]);
    }

    private function withdraw(array $data = [], ?User $as = null)
    {
        return $this->actingAs($as ?? $this->author)->post(
            route('author.manuscripts.withdraw', $this->manuscript),
            array_merge(['withdrawal_reason' => 'I am submitting this elsewhere.', 'confirm_withdrawal' => '1'], $data)
        );
    }

    public function test_author_can_withdraw_and_everything_is_recorded(): void
    {
        Notification::fake();

        $this->withdraw()->assertRedirect();

        $m = $this->manuscript->fresh();
        $this->assertSame('Withdrawn', $m->status);
        $this->assertSame('peer_review', $m->stage, 'the stage is kept');
        $this->assertSame($this->author->id, $m->withdrawn_by);
        $this->assertSame('I am submitting this elsewhere.', $m->withdrawal_reason);
        $this->assertNotNull($m->withdrawn_at);
        $this->assertTrue($m->exclude_from_ml);

        $this->assertSame('cancelled', DB::table('manuscript_reviewer')->where('manuscript_id', $m->id)->value('status'));

        $log = WorkflowAuditLog::where('manuscript_id', $m->id)->where('event_type', AuditEvent::WITHDRAWN->value)->first();
        $this->assertNotNull($log);
        $this->assertSame('peer_review', $log->stage);
        $this->assertSame($this->author->id, $log->performed_by);

        foreach ([$this->eic, $this->editor, $this->reviewer, $this->author] as $user) {
            Notification::assertSentTo($user, ManuscriptNotification::class);
        }
    }

    public function test_reason_and_confirmation_are_required(): void
    {
        $this->withdraw(['withdrawal_reason' => ''])->assertSessionHasErrors('withdrawal_reason');
        $this->withdraw(['confirm_withdrawal' => null])->assertSessionHasErrors('confirm_withdrawal');
        $this->assertSame('Active', $this->manuscript->fresh()->status);
    }

    public function test_only_the_owning_author_can_withdraw(): void
    {
        $this->withdraw([], $this->eic)->assertForbidden();
        $this->assertSame('Active', $this->manuscript->fresh()->status);
    }

    public function test_cannot_withdraw_from_production_or_twice(): void
    {
        $this->manuscript->update(['stage' => 'production']);
        $this->withdraw()->assertSessionHasErrors('withdrawal');
        $this->assertSame('Active', $this->manuscript->fresh()->status);

        $this->manuscript->update(['stage' => 'peer_review']);
        $this->withdraw();
        $this->withdraw()->assertSessionHasErrors('withdrawal');
        $this->assertSame(1, WorkflowAuditLog::where('event_type', AuditEvent::WITHDRAWN->value)->count());
    }

    public function test_withdrawn_manuscripts_are_excluded_from_monitoring_and_ml_export(): void
    {
        $this->assertSame(1, Manuscript::notWithdrawn()->count());

        MlPrediction::create([
            'manuscript_id' => $this->manuscript->id, 'stage' => 'peer_review', 'model_version' => 'early_v1',
            'predicted_days' => 10, 'actual_days' => 12, 'predicted_at' => now(),
        ]);

        $this->withdraw();

        $this->assertSame(0, Manuscript::notWithdrawn()->count());
        $this->assertSame(
            0,
            MlPrediction::whereDoesntHave('manuscript', fn ($m) => $m->where('exclude_from_ml', true))->count()
        );
    }

    public function test_a_withdrawn_manuscript_cannot_receive_revisions(): void
    {
        $this->withdraw();

        $this->actingAs($this->author)
            ->post(route('author.manuscripts.upload-revision', $this->manuscript), [])
            ->assertForbidden();
    }
}
