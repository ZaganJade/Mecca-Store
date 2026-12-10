<?php

use App\Modules\Analytics\Jobs\ExpireReportExports;
use App\Modules\Inventory\Jobs\ReleaseExpiredReservations;
use App\Modules\Inventory\Jobs\ScanLowStock;
use App\Modules\Order\Jobs\CloseDeliveredOrderWindowsJob;
use App\Modules\Payment\Jobs\ExpireOverduePayments;
use App\Modules\Payment\Jobs\ReconcilePayments;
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

// Payment online lewat batas waktu → expired → order T-O04 + release reservasi (AC-6.6).
Schedule::job(new ExpireOverduePayments)
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer();

// Masa berlaku file ekspor ditutup otomatis (FSD 5.3.6).
Schedule::job(new ExpireReportExports)
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer();

// Tracking provider diperbarui berkala; satu poll tidak boleh bertumpuk.
Schedule::job(new PollShipmentTracking)
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->onOneServer();

// Scan stok menipis (FR-025); logika scan diisi Story 9.3.
Schedule::job(new ScanLowStock)
    ->hourly()
    ->withoutOverlapping()
    ->onOneServer();

// Rekonsiliasi payment provider vs internal (AC-6.5); perbandingan diisi Story 6.5.
Schedule::job(new ReconcilePayments)
    ->hourly()
    ->withoutOverlapping()
    ->onOneServer();

// Backup database harian terenkripsi (SEC-12, NFR-06: RPO <= 24 jam).
Schedule::command('backup:run')
    ->dailyAt('01:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->onOneServer();
