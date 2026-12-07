<?php

namespace App\Modules\Order\Listeners;

use App\Modules\Order\Contracts\OrderTransitions;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Exceptions\InvalidOrderTransition;
use App\Modules\Order\Domain\OrderTransition;
use App\Modules\Payment\Domain\Events\PaymentPaid;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Payment terverifikasi paid -> order confirmed (T-O03, AC-8.1 prasyarat).
 *
 * Listener antre agar webhook tidak menyentuh state machine Order secara
 * sinkron (AD-12). Idempotent: transisi hanya berlaku dari pending_payment;
 * event ulang untuk order yang sudah confirmed diabaikan.
 */
final class ConfirmOrderOnPaymentPaid implements ShouldQueue
{
    public function __construct(private readonly OrderTransitions $transitions) {}

    public function handle(PaymentPaid $event): void
    {
        try {
            $this->transitions->apply(
                $event->orderId,
                OrderTransition::ConfirmPaid,
                Actor::system(),
            );
        } catch (InvalidOrderTransition) {
            // Order sudah confirmed/expired/cancelled; event ulang tidak berdampak.
        }
    }
}
