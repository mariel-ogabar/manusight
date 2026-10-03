<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('manuscripts:check-deadlines')->dailyAt('08:00');
Schedule::command('ml:recalculate-baselines')->dailyAt('02:00');
Schedule::command('timeline:check-delays')->dailyAt('07:00');

// Phase 3: status engine + delay detection. Hourly by default (TIMELINE_MONITOR_FREQUENCY=daily to relax).
config('timeline.monitor_frequency') === 'daily'
    ? Schedule::command('timeline:monitor')->dailyAt('06:30')->withoutOverlapping()
    : Schedule::command('timeline:monitor')->hourly()->withoutOverlapping();
