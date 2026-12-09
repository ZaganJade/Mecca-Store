<?php

namespace App\Modules\Order\Listeners;

use App\Modules\Inventory\Contracts\StockReservations;
use App\Modules\Order\Contracts\OrderTransitions;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Exceptions\InvalidOrderTransition;
use App\Modules\Order\Domain\OrderTransition;
use App\Modules\Payment\Domain\Events\PaymentExpired;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;

/**
 * T-O04: order pending_payment menjadi expired saat payment kedaluwarsa, dan
 * reservasinya dilepas sinkron di transaksi yang sama (AD-12, AC-6.6).
 */
final class ExpireOrderOnPaymentExpired implements ShouldQueue
{
    public function __construct(
        private readonly OrderTransitions $transitions,
        private readonly StockReservations $reservations,
    ) {}

    public function handle(PaymentExpired $event): void
    {
        DB::transaction(function () use ($event): void {
            try {
                $this->transitions->apply($event->orderId, OrderTransition::Expire, Actor::system());
            } catch (InvalidOrderTransition) {
                // Order sudah confirmed/cancelled/expired; event ulang tidak berdampak.
                return;
            }

            $this->reservations->release($event->orderId, 'expired');
        }, 3);
    }
}
