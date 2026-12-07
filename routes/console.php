<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('overtime:refresh-states')->everyMinute()->withoutOverlapping();
Schedule::command('attendance:detect-findings')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('exports:prune')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')
    ->everyMinute()
    ->withoutOverlapping()
    ->when(fn (): bool => config('queue.default') !== 'sync');
