<?php

namespace App\Modules\Order\Actions;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Inventory\Contracts\ReservationDeadline;
use App\Modules\Inventory\Contracts\StockReservations;
use App\Modules\Order\Contracts\CheckoutOrderRequest;
use App\Modules\Order\Contracts\OrderPlacement;
use App\Modules\Order\Contracts\PlacedOrder;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\PaymentMethod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

final class PlaceCheckoutOrder implements OrderPlacement
{
    public function __construct(
        private readonly OpenOrder $open,
        private readonly StockReservations $stock,
        private readonly ReservationDeadline $deadlines,
        private readonly AuditLog $audit,
    ) {}

    public function place(CheckoutOrderRequest $request): PlacedOrder
    {
        return DB::transaction(function () use ($request): PlacedOrder {
            $data = $request->data;
            $deadline = $this->deadlines->forPayment($data['payment_method']);
            $data['payment_method'] = PaymentMethod::from($data['payment_method']);
            $data['expires_at'] = $deadline;
            $order = $this->open->handle($data, $request->items);
            $this->stock->reserve($order->id, $request->reservations, $deadline);
            $this->audit->record(
                actorId: $order->customer_id, actorRole: $data['actor_role'],
                action: 'order.checkout_placed', objectType: 'order', objectId: (string) $order->id,
                after: ['order_number' => $order->order_number, 'status' => $order->status->value, 'total' => $order->total],
            );

            return $this->result($order);
        });
    }

    public function findPlaced(int $orderId): ?PlacedOrder
    {
        $order = Order::query()->find($orderId);

        return $order === null ? null : $this->result($order);
    }

    private function result(Order $order): PlacedOrder
    {
        return new PlacedOrder(
            $order->id, $order->order_number,
            $order->customer_id === null
                ? URL::temporarySignedRoute('orders.confirmation', $order->expires_at, ['order' => $order->order_number])
                : route('orders.confirmation', $order),
        );
    }
}
