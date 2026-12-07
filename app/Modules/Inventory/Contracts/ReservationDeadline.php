<?php

namespace App\Modules\Inventory\Contracts;

use Carbon\CarbonImmutable;

interface ReservationDeadline
{
    public function forPayment(string $paymentMethod): CarbonImmutable;
}
