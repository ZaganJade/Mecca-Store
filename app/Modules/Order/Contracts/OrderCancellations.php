<?php

namespace App\Modules\Order\Contracts;

use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Exceptions\InvalidOrderTransition;
use App\Modules\Order\Domain\Order;

/**
 * Pembatalan order sesuai FSD 5.3.2 dan BRULE-08 (FR-018).
 */
interface OrderCancellations
{
    /**
     * @param  bool  $ownerException  pengecualian owner untuk order yang sudah dikirim (BRULE-08)
     *
     * @throws InvalidOrderTransition
     */
    public function cancel(int $orderId, Actor $actor, string $reason, bool $ownerException = false): Order;
}
