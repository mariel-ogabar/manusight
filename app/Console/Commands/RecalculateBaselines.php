<?php

namespace App\Console\Commands;

use App\Models\HistoricalBaseline;
use App\Models\MlPrediction;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class RecalculateBaselines extends Command
{
    protected $signature = 'ml:recalculate-baselines';

    protected $description = 'Recompute the historical mean/median actual_days per stage — the fallback used when an early ML model is NOT_READY (section 17).';

    public function handle(): int
    {
        $stages = MlPrediction::query()
            ->whereNotNull('actual_days')
            ->distinct()
            ->pluck('stage');

        if ($stages->isEmpty()) {
            $this->info('No ml_predictions rows with actual_days yet — nothing to baseline.');
            return self::SUCCESS;
        }

        foreach ($stages as $stage) {
            $actuals = MlPrediction::query()
                ->where('stage', $stage)
                ->whereNotNull('actual_days')
                ->orderBy('actual_days')
                ->pluck('actual_days')
                ->map(fn ($value) => (float) $value)
                ->values();

            $count  = $actuals->count();
            $mean   = round($actuals->avg(), 4);
            $median = round($this->median($actuals), 4);

            HistoricalBaseline::updateOrCreate(
                ['stage' => $stage],
                [
                    'mean_days'     => $mean,
                    'median_days'   => $median,
                    'sample_size'   => $count,
                    'calculated_at' => now(),
                ]
            );

            $this->line("{$stage}: n={$count} mean={$mean} median={$median}");
        }

        $this->info('Baselines recalculated for ' . $stages->count() . ' stage(s).');

        return self::SUCCESS;
    }

    private function median(Collection $sortedValues): float
    {
        $count = $sortedValues->count();

        if ($count === 0) {
            return 0.0;
        }

        $middle = intdiv($count, 2);

        if ($count % 2 === 0) {
            return ($sortedValues[$middle - 1] + $sortedValues[$middle]) / 2;
        }

        return $sortedValues[$middle];
    }
}