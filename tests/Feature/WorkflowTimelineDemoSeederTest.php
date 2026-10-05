<?php

namespace Tests\Feature;

use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\StageSchedule;
use Database\Seeders\DemoJournalSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SubjectAreaSeeder;
use Database\Seeders\WorkflowDemoSeeder;
use Database\Seeders\WorkflowTimelineDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkflowTimelineDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    private function seedDemo(): void
    {
        Storage::fake('public');
        Notification::fake();

        $this->seed([RoleSeeder::class, SubjectAreaSeeder::class, DemoJournalSeeder::class, WorkflowDemoSeeder::class]);
        $this->seed(WorkflowTimelineDemoSeeder::class);
    }

    private function schedules(string $titleStart)
    {
        $m = Manuscript::where('title', 'like', $titleStart . '%')->firstOrFail();

        return [$m, StageSchedule::where('manuscript_id', $m->id)->orderBy('position')->get()->keyBy('stage')];
    }

    public function test_every_workflow_demo_manuscript_gets_a_complete_timeline(): void
    {
        $this->seedDemo();

        $manuscripts = Manuscript::all();
        $this->assertCount(19, $manuscripts);

        foreach ($manuscripts as $m) {
            $this->assertSame(5, StageSchedule::where('manuscript_id', $m->id)->count(), "{$m->title}: five schedule rows");
            $this->assertSame(5, MlPrediction::where('manuscript_id', $m->id)->whereNotNull('predicted_days')->count(), "{$m->title}: five ML estimates");
            $this->assertSame(
                0,
                StageSchedule::where('manuscript_id', $m->id)->where(fn ($q) => $q->whereNull('scheduled_start_date')->orWhereNull('scheduled_end_date'))->count(),
                "{$m->title}: every stage has scheduled dates"
            );
        }
    }

    public function test_the_published_manuscript_has_every_stage_finished(): void
    {
        $this->seedDemo();

        [$m, $rows] = $this->schedules('Digital Health Records');

        foreach (['initial_assessment', 'peer_review', 'production', 'publication'] as $stage) {
            $this->assertNotNull($rows[$stage]->actual_end_date, "$stage finished");
            $this->assertNotNull($rows[$stage]->actual_duration, "$stage has an actual duration");
            $this->assertNotNull(
                MlPrediction::where('manuscript_id', $m->id)->where('stage', $stage)->value('actual_days'),
                "$stage ml_predictions.actual_days"
            );
        }
        $this->assertTrue((bool) $rows['revision']->is_skipped);
        $this->assertTrue($m->fresh()->created_at->lt(now()->subDays(55)), 'submission is backdated');
    }

    public function test_in_progress_stages_match_where_each_manuscript_sits(): void
    {
        $this->seedDemo();

        [, $fresh] = $this->schedules('Machine Learning Approaches');
        $this->assertNotNull($fresh['initial_assessment']->actual_start_date);
        $this->assertNull($fresh['initial_assessment']->actual_end_date);
        $this->assertNull($fresh['peer_review']->actual_start_date);

        [, $review] = $this->schedules('A Two-Column Layout');
        $this->assertNotNull($review['initial_assessment']->actual_end_date);
        $this->assertNotNull($review['peer_review']->actual_start_date);
        $this->assertNull($review['peer_review']->actual_end_date);

        [, $typesetting] = $this->schedules('Rasterizing Manuscript Pages');
        $this->assertNotNull($typesetting['production']->actual_start_date);
        $this->assertNull($typesetting['production']->actual_end_date);
        $this->assertNull($typesetting['publication']->actual_start_date);

        [, $revised] = $this->schedules('Evaluating Blended Learning');
        $this->assertNotNull($revised['revision']->actual_end_date);
        $this->assertFalse((bool) $revised['revision']->is_skipped);
    }

    public function test_rerunning_rebuilds_instead_of_duplicating(): void
    {
        $this->seedDemo();
        $this->seed(WorkflowTimelineDemoSeeder::class);

        $this->assertSame(19 * 5, StageSchedule::count());
        $this->assertSame(19 * 5, MlPrediction::count());
    }
}