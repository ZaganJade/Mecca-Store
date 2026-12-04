<?php

use App\Modules\Inventory\Jobs\ReleaseExpiredReservations;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Reservasi yang lewat expires_at dilepas otomatis (T-O04, ARC-03).
// Dijalankan tiap menit karena expiry dihitung dalam menit dari Settings.
Schedule::job(new ReleaseExpiredReservations)
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer();
