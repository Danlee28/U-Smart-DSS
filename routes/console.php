<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Http\Controllers\ExternalDataController;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('dss:sync-external-sources', function (ExternalDataController $controller) {
    $count = $controller->synchronizeScheduledSources();
    $this->info("Completed {$count} configured external DSS source synchronization(s).");
})->purpose('Synchronize enabled scheduled official DSS data sources');

Schedule::command('dss:sync-external-sources')->dailyAt('02:00')->withoutOverlapping();
