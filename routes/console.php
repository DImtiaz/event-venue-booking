<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('bookings:expire-holds')->hourly()->withoutOverlapping();
Schedule::command('bookings:due-reminders')->dailyAt('10:00');
Schedule::command('demo:reset')->dailyAt('04:00')->when(fn (): bool => (bool) config('app.demo'));
