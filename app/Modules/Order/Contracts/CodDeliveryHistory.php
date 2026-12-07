<?php

namespace App\Modules\Order\Contracts;

use DateTimeInterface;

interface CodDeliveryHistory
{
    public function failedCount(int $customerId, DateTimeInterface $since): int;
}
