<?php

namespace App\Modules\Inventory\Listeners;

use App\Modules\Inventory\Contracts\StockReservations;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Shipping\Domain\Events\ShipmentCreated;
use Illuminate\Contracts\Queue\ShouldQueue;

final class CommitCodStockOnShipmentCreated implements ShouldQueue
{
    public function __construct(
        private readonly StockReservations $stockReservations,
    ) {}

    public function handle(ShipmentCreated $event): void
    {
        if ($event->paymentMethod !== PaymentMethod::Cod->value) {
            return;
        }

        $this->stockReservations->commit($event->orderId);
    }
}
