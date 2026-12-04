<?php

namespace App\Modules\Order\Infrastructure;

use App\Modules\Order\Contracts\OrderLedger;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderItem;
use App\Modules\Order\Domain\OrderLedgerView;

final class EloquentOrderLedger implements OrderLedger
{
    public function find(int $orderId): ?OrderLedgerView
    {
        $order = Order::query()->with('items')->find($orderId);

        if ($order === null) {
            return null;
        }

        $lines = [];

        foreach ($order->items as $item) {
            /** @var OrderItem $item */
            $lines[] = [
                'sku_id' => $item->product_variant_id,
                'quantity' => $item->quantity,
                'line_total' => $item->line_total,
                'discount_amount' => $item->discount_amount,
                'unit_hpp' => $item->unit_hpp,
            ];
        }

        return new OrderLedgerView(
            orderId: $order->id,
            orderNumber: $order->order_number,
            paymentMethod: $order->payment_method->value,
            shippingFee: $order->shipping_fee,
            placedAt: $order->placed_at,
            lines: $lines,
        );
    }
}
