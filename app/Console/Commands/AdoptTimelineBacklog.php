<?php

namespace App\Console\Commands;

use App\Services\Alerts\AlertEngine;
use App\Services\Alerts\AlertService;
use Illuminate\Console\Command;

class AdoptTimelineBacklog extends Command
{
    protected $signature = 'timeline:adopt-backlog';
    protected $description = 'Record alerts for conditions that already exist WITHOUT notifying anyone. Run once when turning the monitor on for existing data.';

    public function handle(AlertEngine $engine, AlertService $alerts): int
    {
        $t = $engine->run(null, true);
        $adopted = $alerts->adoptPending();

        $this->info("Adopted backlog: {$t['checked']} manuscripts checked, {$t['created']} alerts recorded, {$adopted} unsent notifications marked as handled. Nobody was notified.");

        return self::SUCCESS;
    }
}
