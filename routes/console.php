<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Items stay in the admin Trash for 60 days, then are deleted for good (needs the schedule:run cron line, docs/reference/DEPLOYMENT.md).
Schedule::command('trash:purge')->dailyAt('03:20')->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
