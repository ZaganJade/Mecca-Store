<?php

namespace App\Modules\Pricing\Listeners;

use App\Modules\Order\Domain\Events\OrderPlaced;
use App\Modules\Pricing\Contracts\ProfitSnapshots;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Menyusun snapshot profit saat order dibuat. Idempotent: satu snapshot per order.
 */
final class CaptureOrderProfitSnapshot implements ShouldQueue
{
    public function __construct(private readonly ProfitSnapshots $snapshots) {}

    public function handle(OrderPlaced $event): void
    {
        $this->snapshots->capture($event->orderId);
    }
}
