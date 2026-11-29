<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Search for listings every 2 hours from 7 AM to 9 PM Central.
// On a Mac with Herd, keep `php artisan schedule:work` running (see README).
Schedule::command('sparkhouse:poll')
    ->cron('7 7-21/2 * * *')
    ->timezone('America/Chicago')
    ->withoutOverlapping(30);

// Friends: their first search right after setup, and the "matches ready" email about 30 minutes later.
Schedule::command('sparkhouse:friends')
    ->everyMinute()
    ->withoutOverlapping(30)
    ->runInBackground();

// Friends: an evening email with new strong matches, if there are any.
Schedule::command('sparkhouse:friends --digest')
    ->dailyAt('18:00')
    ->timezone('America/Chicago')
    ->runInBackground();
