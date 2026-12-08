<?php

use App\Modules\Inventory\Jobs\ReleaseExpiredReservations;
use App\Modules\Order\Jobs\CloseDeliveredOrderWindowsJob;
use App\Modules\Return\Jobs\ExpirePendingReturns;
use App\Modules\Shipping\Jobs\PollShipmentTracking;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new CloseDeliveredOrderWindowsJob)->everyMinute()->withoutOverlapping()->onOneServer();
Schedule::job(new ExpirePendingReturns)->everyMinute()->withoutOverlapping()->onOneServer();

// Reservasi yang lewat expires_at dilepas otomatis (T-O04, ARC-03).
// Dijalankan tiap menit karena expiry dihitung dalam menit dari Settings.
Schedule::job(new ReleaseExpiredReservations)
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer();

// Tracking provider diperbarui berkala; satu poll tidak boleh bertumpuk.
Schedule::job(new PollShipmentTracking)
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->onOneServer();
