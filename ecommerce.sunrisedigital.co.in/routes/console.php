<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('store:send-onboarding-reminders')->dailyAt('09:00');
Schedule::command('store:send-quote-follow-ups')->dailyAt('09:05');
Schedule::command('store:send-renewal-reminders')->dailyAt('09:10');
Schedule::command('store:send-wishlist-deal-alerts')->dailyAt('09:15');
