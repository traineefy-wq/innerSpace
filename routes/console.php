<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Needs the scheduler running: `* * * * * php artisan schedule:run` (cron) or `php artisan schedule:work` in development.
Schedule::command('reminders:send')->hourly()->withoutOverlapping();
