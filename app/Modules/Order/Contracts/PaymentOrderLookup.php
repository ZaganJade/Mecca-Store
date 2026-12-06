<?php

namespace App\Modules\Order\Contracts;

use App\Modules\Order\Domain\PaymentOrderSnapshot;

interface PaymentOrderLookup
{
    /** When locking, callers must hold a database transaction. */
    public function find(int $orderId, bool $forUpdate = false): ?PaymentOrderSnapshot;
}
