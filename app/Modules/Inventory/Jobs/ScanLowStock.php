<?php

namespace App\Modules\Inventory\Jobs;

use App\Modules\Administration\Contracts\Settings;
use App\Modules\Inventory\Domain\Events\StockLow;
use App\Modules\Inventory\Domain\StockBalance;
use App\Support\Queue\JobExecution;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;

/**
 * Scan SKU di bawah ambang stok (ARC-03, FR-025), dijadwalkan tiap jam.
 *
 * Satu `StockLow` per scan berisi SKU yang belum dialertkan hari ini
 * (tanggal Asia/Jakarta), sehingga admin menerima pengingat harian selama
 * stok masih menipis, bukan email tiap jam.
 */
final class ScanLowStock implements ShouldQueue
{
    use Queueable;

    public function handle(Settings $settings): void
    {
        $default = (int) $settings->get('inventory.low_stock_threshold');
        $today = now()->setTimezone('Asia/Jakarta')->toDateString();
        $items = [];

        StockBalance::query()
            ->with('variant.product')
            ->lowStock($default)
            ->orderBy('id')
            ->lazyById(200)
            ->each(function (StockBalance $balance) use ($default, $today, &$items): void {
                if (! JobExecution::once("inventory.stock-low:{$balance->id}:{$today}", static fn () => null)) {
                    return;
                }

                $items[] = [
                    'sku' => (string) $balance->variant?->sku,
                    'product_name' => (string) $balance->variant?->product?->name,
                    'available' => $balance->available(),
                    'threshold' => $balance->lowStockThreshold($default),
                ];
            });

        if ($items !== []) {
            StockLow::dispatch((string) Str::ulid(), $items, now()->toImmutable());
        }
    }
}
