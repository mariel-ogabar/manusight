<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('manuscripts:check-deadlines')->dailyAt('08:00');
Schedule::command('ml:recalculate-baselines')->dailyAt('02:00');
Schedule::command('timeline:check-delays')->dailyAt('07:00');
