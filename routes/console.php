<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:heartbeat')->everyFiveMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('subscriptions:sync')->dailyAt('00:30')->onOneServer();
Schedule::command('invoices:send-reminders')->dailyAt('08:00')->onOneServer();
