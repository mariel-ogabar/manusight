<?php

namespace App\Console\Commands;

use App\Services\DelayDetector;
use Illuminate\Console\Command;

class CheckTimelineDelays extends Command
{
    protected $signature = 'timeline:check-delays';
    protected $description = 'Flag overdue, at-risk, late-start and running-long stages and notify the EIC of new alerts. Never changes a schedule.';

    public function handle(DelayDetector $detector): int
    {
        $totals = $detector->run();

        $this->info("Checked {$totals['checked']} manuscripts: {$totals['created']} new alerts, {$totals['resolved']} resolved.");

        return self::SUCCESS;
    }
}
