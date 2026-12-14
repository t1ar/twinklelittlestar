<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('notifications:cleanup')->dailyAt('03:00')->withoutOverlapping();
Schedule::command('images:cleanup')->dailyAt('03:30')->withoutOverlapping();
Schedule::command('communities:purge-deleted')->dailyAt('03:45')->withoutOverlapping();
