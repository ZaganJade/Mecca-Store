<?php

namespace App\Modules\Inventory\Infrastructure;

use App\Modules\Inventory\Contracts\ReservationDeadline;
use App\Modules\Order\Domain\PaymentMethod;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

final class PolicyReservationDeadline implements ReservationDeadline
{
    public function __construct(private readonly ReservationExpiryPolicy $policy) {}

    public function forPayment(string $paymentMethod): CarbonImmutable
    {
        $deadline = $this->policy->expiresAt(PaymentMethod::from($paymentMethod));
        if (! $deadline->isFuture()) {
            throw ValidationException::withMessages(['checkout' => 'Batas waktu reservasi belum dikonfigurasi. Hubungi toko.']);
        }

        return $deadline;
    }
}
