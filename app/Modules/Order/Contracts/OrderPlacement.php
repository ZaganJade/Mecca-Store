<?php

namespace App\Modules\Order\Contracts;

interface OrderPlacement
{
    public function place(CheckoutOrderRequest $request): PlacedOrder;

    /** Dipanggil hanya setelah Checkout memeriksa attempt milik cart/session aktif. */
    public function findPlaced(int $orderId): ?PlacedOrder;
}
