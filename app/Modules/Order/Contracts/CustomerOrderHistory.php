<?php

namespace App\Modules\Order\Contracts;

use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Support\JakartaTime;

/**
 * Baca-saja untuk modul lain (AD-9): apakah pelanggan direferensikan order.
 * Retur selalu menunjuk order milik pelanggan yang sama, jadi ikut tercakup.
 */
final class CustomerOrderHistory
{
    public function exists(int $customerId): bool
    {
        return Order::query()->where('customer_id', $customerId)->exists();
    }

    /**
     * Ringkasan order untuk dashboard akun pelanggan. Angka dari snapshot order (AD-10).
     *
     * @return array{
     *     active: int,
     *     awaiting_payment: int,
     *     recent: list<array{order_number: string, status: string, status_label: string, total: int, items_count: int, placed_at_display: string}>
     * }
     */
    public function overview(int $customerId, int $recentLimit = 3): array
    {
        $orders = Order::query()->where('customer_id', $customerId);
        $final = array_map(
            fn (OrderStatus $status) => $status->value,
            array_filter(OrderStatus::cases(), fn (OrderStatus $status) => $status->isFinal()),
        );

        return [
            'active' => (clone $orders)->whereNotIn('status', $final)->count(),
            'awaiting_payment' => (clone $orders)->where('status', OrderStatus::PendingPayment)->count(),
            'recent' => array_values((clone $orders)
                ->withCount('items')
                ->latest('placed_at')
                ->latest('id')
                ->limit($recentLimit)
                ->get()
                ->map(fn (Order $order) => [
                    'order_number' => $order->order_number,
                    'status' => $order->status->value,
                    'status_label' => $order->status->label(),
                    'total' => $order->total,
                    'items_count' => (int) $order->items_count,
                    'placed_at_display' => JakartaTime::format($order->placed_at),
                ])
                ->all()),
        ];
    }
}
