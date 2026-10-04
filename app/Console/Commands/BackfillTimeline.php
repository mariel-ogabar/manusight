<?php

namespace App\Console\Commands;

use App\Services\TimelineBackfill;
use Illuminate\Console\Command;

class BackfillTimeline extends Command
{
    protected $signature = 'timeline:backfill {--dry-run : Show what would be created and save nothing}';
    protected $description = 'Create schedule rows for in-flight manuscripts that predate the timeline feature. Skips manuscripts that already have rows.';

    public function handle(TimelineBackfill $backfill): int
    {
        $dry = (bool) $this->option('dry-run');

        if (! $dry && ! $this->confirm('This creates stage_schedules rows for in-flight manuscripts. Run it for real?', false)) {
            $this->warn('Cancelled. Nothing was changed. Use --dry-run to preview.');

            return self::SUCCESS;
        }

        $t = $backfill->run($dry);

        $this->info(($dry ? '[DRY RUN, nothing saved] ' : '') . "Schedules " . ($dry ? 'that would be created' : 'created') . ": {$t['created']}");
        $this->line("  Stages marked completed from existing timestamps: {$t['stages_completed']}");
        $this->line("  Revision stages skipped (no revision was requested): {$t['stages_skipped']}");
        $this->line("Left alone: {$t['already_scheduled']} already scheduled, {$t['published']} published, {$t['rejected']} rejected.");

        if ($t['needs_review'] !== []) {
            $this->warn(count($t['needs_review']) . ' manuscript(s) need a manual look and were skipped:');
            $this->table(['Reference', 'Reason'], array_map(fn ($r) => [$r['reference_no'], $r['reason']], $t['needs_review']));
        }

        return self::SUCCESS;
    }
}
