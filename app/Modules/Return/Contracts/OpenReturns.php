<?php

namespace App\Modules\Return\Contracts;

interface OpenReturns
{
    public function existsForOrder(int $orderId): bool;
}
