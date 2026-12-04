<?php

namespace App\Modules\Order\Contracts;

use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Exceptions\InvalidOrderTransition;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderTransition;

/**
 * Satu-satunya pintu perubahan status order (AD-2).
 *
 * Dipanggil oleh Http admin dan listener milik modul Order. Modul lain tidak
 * memanggilnya langsung; mereka mendispatch event yang ditangani listener Order (AD-12).
 */
interface OrderTransitions
{
    /**
     * @throws InvalidOrderTransition bila transisi tidak ada di matriks FSD 5.3.2
     */
    public function apply(int $orderId, OrderTransition $transition, Actor $actor, ?string $reason = null): Order;
}
