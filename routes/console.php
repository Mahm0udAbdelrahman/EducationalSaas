<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Runs daily rather than on the 1st: students enrolled mid-month get billed the next morning,
 * and a missed run catches up. Each student is billed once per group and month.
 */
Schedule::command('finance:generate-monthly-charges')->dailyAt('01:00')->withoutOverlapping()->onOneServer();

/*
 * Late morning, so the reminder reaches parents at a reasonable hour, after the night's billing run.
 */
Schedule::command('guardians:send-payment-reminders')->dailyAt('11:00')->withoutOverlapping()->onOneServer();

/*
 * Early morning, so a platform that ran out of grace days is closed before the day's sessions start.
 */
Schedule::command('subscriptions:suspend-expired')->dailyAt('03:00')->withoutOverlapping()->onOneServer();
