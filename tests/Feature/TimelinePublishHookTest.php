<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\JournalStaff;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\PublicationIssue;
use App\Models\StageSchedule;
use App\Models\User;
use App\Services\TimelineScheduler;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Phase 9: the publish() hook in PublicationIssueController, driven through
 * the real draft -> layout -> ready_to_publish -> published pipeline.
 */
class TimelinePublishHookTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;
    private User $pd;
    private User $author;
    private User $twgCoordinator;
    private User $twgTypesetter;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Storage::fake('public');
        $this->seed(RoleSeeder::class);

        $this->pd = $this->makeUser('Patricia', 'Santos', 'pd@test.local', 'publication_director');
        $this->author = $this->makeUser('Andres', 'Cruz', 'author@test.local', 'author');
        $this->twgCoordinator = $this->makeUser('Trisha', 'Manalo', 'twgcoordinator@test.local', 'twg_coordinator');
        $this->twgTypesetter = $this->makeUser('Tina', 'Bautista', 'twgtypesetter@test.local', 'twg_member');

        $this->journal = Journal::create([
            'title' => 'Journal of Applied Computing (Test)', 'abbreviation' => 'JAC-TEST', 'acronym' => 'JAC',
            'description' => 'Test journal.', 'ref_prefix' => 'JAC', 'ref_year' => (string) now()->year,
            'ref_digits' => 4, 'eic_id' => $this->pd->id, 'twg_coordinator_id' => $this->twgCoordinator->id,
        ]);

        JournalStaff::create(['journal_id' => $this->journal->id, 'user_id' => $this->twgTypesetter->id, 'role' => 'twg_member']);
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

    private function scheduledManuscript(array $overrides = []): Manuscript
    {
        $manuscript = Manuscript::create(array_merge([
            'user_id' => $this->author->id, 'journal_id' => $this->journal->id, 'reference_no' => 'JAC-' . uniqid(),
            'title' => 'Timeline Publish Paper', 'abstract' => 'Test abstract.', 'page_count' => 10,
            'stage' => 'production', 'production_stage' => 'ready_for_publication', 'license' => 'CC BY 4.0',
        ], $overrides));

        foreach (array_keys(StageSchedule::STAGES) as $i => $stage) {
            MlPrediction::create([
                'manuscript_id' => $manuscript->id, 'stage' => $stage, 'model_version' => $stage . '_early_v1',
                'predicted_days' => [3, 14, 7, 5, 2][$i], 'predicted_at' => now(),
            ]);
        }

        app(TimelineScheduler::class)->initialize($manuscript, CarbonImmutable::parse('2026-10-01'));

        return $manuscript;
    }

    private function publishThroughPipeline(Manuscript $manuscript): void
    {
        $issue = PublicationIssue::create([
            'journal_id' => $this->journal->id, 'volume' => '1', 'issue_number' => (string) random_int(1000, 9999),
            'status' => 'draft', 'created_by' => $this->pd->id,
        ]);

        $this->actingAs($this->pd)->post(route('publication-director.publication-issues.attach', $issue), ['manuscript_id' => $manuscript->id]);
        $this->actingAs($this->pd)->post(route('publication-director.publication-issues.send-to-layout', $issue))->assertRedirect();
        $this->actingAs($this->twgCoordinator)->post(route('twg.publication-issues.assign-typesetter', $issue), [
            'assigned_issue_typesetter_id' => $this->twgTypesetter->id,
        ])->assertRedirect();
        $this->actingAs($this->twgTypesetter)->post(route('twg.publication-issues.upload-layout', $issue), [
            'combined_file' => UploadedFile::fake()->create('combined.pdf', 100, 'application/pdf'),
        ])->assertRedirect();
        $this->actingAs($this->twgCoordinator)->post(route('twg.publication-issues.approve-layout', $issue))->assertRedirect();

        $this->actingAs($this->pd)->post(
            route('publication-director.publication-issues.publish', $issue),
            ['manuscript_pages' => [$manuscript->id => 1]]
        )->assertSessionHas('success');
    }

    public function test_publishing_completes_the_publication_row_and_leaves_ml_and_scheduled_values_alone(): void
    {
        $manuscript = $this->scheduledManuscript(['publication_started_at' => now()->subDays(3)]);
        $before = StageSchedule::where('manuscript_id', $manuscript->id)->where('stage', 'publication')->first();

        $this->publishThroughPipeline($manuscript);

        $row = StageSchedule::where('manuscript_id', $manuscript->id)->where('stage', 'publication')->first();

        $this->assertNotNull($row->actual_end_date);
        $this->assertEqualsWithDelta(3.0, (float) $row->actual_duration, 0.1);
        $this->assertEquals($before->ml_estimated_duration, $row->ml_estimated_duration);
        $this->assertEquals($before->scheduled_duration, $row->scheduled_duration);
        $this->assertSame($before->scheduled_start_date->toDateString(), $row->scheduled_start_date->toDateString());
        $this->assertSame($before->scheduled_end_date->toDateString(), $row->scheduled_end_date->toDateString());

        // The ML training target comes from publication_started_at, not updated_at.
        $prediction = MlPrediction::where('manuscript_id', $manuscript->id)->where('stage', 'publication')->first();
        $this->assertEqualsWithDelta(3.0, (float) $prediction->actual_days, 0.1);
        $this->assertEquals(2, $prediction->predicted_days);
        $this->assertNotNull($manuscript->fresh()->publication_completed_at);
    }

    public function test_publishing_a_manuscript_with_no_schedule_rows_still_works(): void
    {
        $manuscript = $this->scheduledManuscript();
        StageSchedule::where('manuscript_id', $manuscript->id)->delete();

        $this->publishThroughPipeline($manuscript);

        $this->assertSame(0, StageSchedule::where('manuscript_id', $manuscript->id)->count());
        $this->assertNotNull($manuscript->fresh()->published_at);
    }
}
