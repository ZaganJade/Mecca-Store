<?php

namespace App\Modules\Payment\Domain\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Pembayaran terverifikasi paid (AD-12, katalog event architecture.md).
 *
 * Kontrak progresif AD-14: event ini didefinisikan lebih dulu agar Notification
 * dapat berlangganan; Story 6.1/6.2 yang mendispatch-nya dari modul Payment.
 */
final class PaymentPaid implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly string $eventId,
        public readonly int $orderId,
        public readonly int $amount,
        public readonly CarbonImmutable $occurredAt,
    ) {}
}
