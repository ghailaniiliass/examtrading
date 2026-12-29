<?php
use Illuminate\Support\Facades\Schedule;

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('market:sync-binance')
    ->everyMinute()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/binance-sync.log'));

Schedule::command('market:sync-casablanca')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/casablanca-sync.log'));
