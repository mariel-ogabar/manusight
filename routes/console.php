<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('manuscripts:check-deadlines')->dailyAt('08:00');