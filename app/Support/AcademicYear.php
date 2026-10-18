<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Academic year helper for the reports. Nothing is stored: the academic
 * year is always derived from a date and config('reports.academic_year_start_month').
 */
class AcademicYear
{
    public static function startMonth(): int
    {
        return max(1, min(12, (int) config('reports.academic_year_start_month', 6)));
    }

    /** Calendar year in which the academic year containing $date began. */
    public static function startYearOf(CarbonInterface $date): int
    {
        return $date->month >= self::startMonth() ? $date->year : $date->year - 1;
    }

    /** "2025-2026" (or just "2025" when the year starts in January). */
    public static function label(CarbonInterface|string $date): string
    {
        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);
        $start = self::startYearOf($date);

        return self::startMonth() === 1 ? (string) $start : $start . '-' . ($start + 1);
    }

    /**
     * Start and end date of an academic year label such as "2025-2026".
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function range(string $label): array
    {
        $startYear = (int) substr($label, 0, 4);
        $start = Carbon::create($startYear, self::startMonth(), 1)->startOfDay();
        $end = $start->copy()->addYear()->subDay()->endOfDay();

        return [$start, $end];
    }

    /**
     * Dropdown options (newest first) from the academic year of $earliest up to
     * the current one. With no data yet, only the current year is returned.
     *
     * @return array<int, string>
     */
    public static function options(CarbonInterface|string|null $earliest = null): array
    {
        $current = self::startYearOf(Carbon::now());
        $first = $earliest
            ? self::startYearOf($earliest instanceof CarbonInterface ? $earliest : Carbon::parse($earliest))
            : $current;
        $first = min($first, $current);

        $options = [];
        for ($y = $current; $y >= $first; $y--) {
            $options[] = self::startMonth() === 1 ? (string) $y : $y . '-' . ($y + 1);
        }

        return $options;
    }
}
