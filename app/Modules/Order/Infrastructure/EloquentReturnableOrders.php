<?php

namespace App\Modules\Order\Infrastructure;

use App\Modules\Order\Contracts\ReturnableOrders;
use App\Modules\Order\Contracts\ReturnOrderSnapshot;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderItem;
use App\Modules\Order\Domain\OrderStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class EloquentReturnableOrders implements ReturnableOrders
{
    public function findOwned(string $number, int $customerId): ?ReturnOrderSnapshot
    {
        return $this->snapshot($this->query()->where('order_number', $number)->where('customer_id', $customerId)->first());
    }

    public function findById(int $orderId): ?ReturnOrderSnapshot
    {
        return $this->snapshot($this->query()->find($orderId));
    }

    /** @return Builder<Order> */
    private function query(): Builder
    {
        $query = Order::query()->with('items');
        if (DB::transactionLevel() > 0) {
            $query->lockForUpdate();
        }

        return $query;
    }

    private function snapshot(?Order $order): ?ReturnOrderSnapshot
    {
        if ($order === null) {
            return null;
        }
        $delivered = $order->statusHistories()->where('to_status', OrderStatus::Delivered)->latest('created_at')->first();

        return new ReturnOrderSnapshot(
            $order->id, $order->order_number, $order->customer_id, $order->status->value,
            $delivered === null ? null : CarbonImmutable::instance($delivered->created_at),
            $order->shipping_fee,
            array_values($order->items->map(fn (OrderItem $item): array => [
                'id' => $item->id, 'sku_id' => $item->product_variant_id, 'sku' => $item->sku, 'name' => $item->product_name,
                'quantity' => $item->quantity, 'unit_price' => $item->unit_price, 'discount_amount' => $item->discount_amount,
                'line_total' => $item->line_total,
            ])->all()),
            $order->customer_name,
            $order->customer_email,
            $order->customer_phone,
            $order->shipping_address ?? [],
        );
    }
}
