<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// PBI-26 alur B (TK-07): atur ulang streak yang terputus setiap hari pukul 00.05 WIB.
// Di server, cron menjalankan "php artisan schedule:run" setiap menit (tugas deployment).
Schedule::command('streak:reset-missed')
    ->dailyAt('00:05')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
