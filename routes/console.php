<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('lms:send-training-reminders')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('lms:send-certificate-renewal-reminders')->dailyAt('08:05')->withoutOverlapping();
