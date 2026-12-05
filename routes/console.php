<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Guide earnings are released automatically 24 hours after a tour ends.
// Needs the scheduler: `php artisan schedule:work` locally, or a cron entry
// running `php artisan schedule:run` every minute on the server.
\Illuminate\Support\Facades\Schedule::command('payouts:release')->hourly()->withoutOverlapping();
