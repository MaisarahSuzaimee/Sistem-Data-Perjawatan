<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('database:backup')
    ->dailyAt('18:00')
    ->timezone('Asia/Kuala_Lumpur')
    ->withoutOverlapping()
    ->name('mystaff-daily-database-backup');

Schedule::command('pegawai:purge-pertukaran-luaran')
    ->dailyAt('01:00')
    ->timezone('Asia/Kuala_Lumpur')
    ->withoutOverlapping()
    ->name('mystaff-purge-pertukaran-luaran');

Schedule::command('pegawai:purge-pencen-letak-jawatan')
    ->dailyAt('01:15')
    ->timezone('Asia/Kuala_Lumpur')
    ->withoutOverlapping()
    ->name('mystaff-purge-pencen-letak-jawatan');
