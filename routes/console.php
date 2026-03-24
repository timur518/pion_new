<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cancel expired payments every 15 minutes
Schedule::command('payments:cancel-expired')->everyFifteenMinutes();

// Notify about overdue orders every hour
Schedule::command('orders:notify-overdue')->hourly();

// Generate Yandex YML feeds daily at 3:00 AM
Schedule::command('app:generate-yandex-yml --clean')->dailyAt('03:00');
