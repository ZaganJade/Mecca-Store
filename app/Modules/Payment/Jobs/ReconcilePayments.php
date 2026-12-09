<?php

namespace App\Modules\Payment\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Rekonsiliasi periodik payment provider vs internal (ARC-03, AC-6.5).
 *
 * Dijadwalkan oleh Story 18.2 (AC-18.3); perbandingan via
 * `PaymentGatewayPort::fetchStatus` diisi Story 6.5.
 */
final class ReconcilePayments implements ShouldQueue
{
    use Queueable;

    public function handle(): void {}
}
