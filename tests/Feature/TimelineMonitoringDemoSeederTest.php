<?php

namespace Tests\Feature;

use App\Models\ScheduleAlert;
use Database\Seeders\TimelineMonitoringDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TimelineMonitoringDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_demo_seeder_covers_each_scenario_and_notifies_nobody(): void
    {
        Notification::fake();

        $this->seed(TimelineMonitoringDemoSeeder::class);

        $open = ScheduleAlert::unresolved()->with('manuscript', 'recipients')->get();
        $for  = fn (string $title) => $open->filter(fn ($a) => str_starts_with($a->manuscript->title, $title));

        // One manuscript per scenario, each producing the alert it is named for.
        $this->assertTrue($for('Overdue peer review')->contains(fn ($a) => $a->type === 'overdue' && $a->escalation_level === 3 && $a->priority === 'critical'));
        $this->assertTrue($for('Deadline tomorrow')->contains(fn ($a) => $a->type === 'deadline_urgent'));
        $this->assertTrue($for('Silent reviewer')->contains(fn ($a) => $a->type === 'reviewer_no_response'));
        $this->assertTrue($for('Blocked by author agreement')->contains(fn ($a) => $a->type === 'agreement_pending'));
        $this->assertTrue($for('ML timeline risk')->contains(fn ($a) => $a->type === 'ml_timeline_risk'));

        $revision = $for('Revision overdue')->first(fn ($a) => $a->type === 'overdue');
        $this->assertNotNull($revision);
        $this->assertSame(2, $revision->escalation_level, 'four days overdue sits on the day-3 rung');
        $this->assertContains('author', $revision->recipients->pluck('role')->all());

        $this->assertCount(0, $for('On track'), 'the control manuscript raises nothing');
        $this->assertSame(0, $open->filter(fn ($a) => $a->type === 'overdue' && $a->stage === 'initial_assessment')->count(), 'completed stages leave no open alerts');

        Notification::assertNothingSent();
    }
}
