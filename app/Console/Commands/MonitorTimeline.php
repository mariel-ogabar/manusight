<?php

namespace App\Console\Commands;

use App\Services\Monitoring\StageMonitor;
use Illuminate\Console\Command;

class MonitorTimeline extends Command
{
    protected $signature = 'timeline:monitor';
    protected $description = 'Re-evaluate every stage status and run delay detection. Successor to timeline:check-delays; never changes a schedule.';

    public function handle(StageMonitor $monitor): int
    {
        $t = $monitor->run();

        $this->info("Monitored {$t['checked']} manuscripts: {$t['status_changes']} status changes, {$t['created']} new alerts, {$t['resolved']} resolved.");

        return self::SUCCESS;
    }
}
