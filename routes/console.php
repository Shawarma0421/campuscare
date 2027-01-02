<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Run by "php artisan schedule:work" (the scheduler container in Docker)
Schedule::command('issues:auto-close')->dailyAt('02:00');
Schedule::command('backup:database')->dailyAt('03:00');
