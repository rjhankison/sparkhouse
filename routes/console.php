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
