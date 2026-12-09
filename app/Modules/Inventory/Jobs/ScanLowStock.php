<?php

namespace App\Modules\Inventory\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Scan SKU di bawah ambang stok (ARC-03, FR-025).
 *
 * Dijadwalkan oleh Story 18.2 (AC-18.3); logika scan dan event `StockLow`
 * diisi Story 9.3.
 */
final class ScanLowStock implements ShouldQueue
{
    use Queueable;

    public function handle(): void {}
}
