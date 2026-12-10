<?php

namespace App\Modules\Order\Actions;

use App\Modules\Order\Contracts\PlacedOrder;
use App\Modules\Order\Contracts\ReplacementOrderPlacement;
use App\Modules\Order\Contracts\ReplacementOrderRequest;
use App\Modules\Order\Domain\ActorType;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderKind;
use App\Modules\Order\Domain\OrderNumber;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\OrderStatusHistory;
use App\Modules\Order\Domain\OrderTransition;
use App\Modules\Order\Domain\PaymentMethod;
use Illuminate\Support\Facades\DB;

/**
 * Order pengganti (BRULE-22): nomor sendiri, total nol, bukan penjualan baru.
 *
 * Sengaja tidak memakai OpenOrder/OrderPlaced agar tidak membuat COD settlement,
 * profit snapshot, atau email penjualan. Stock reservasi dilakukan Return lewat
 * kontrak Inventory setelah order ini ada.
 */
final class OpenReplacementOrder implements ReplacementOrderPlacement
{
    public function place(ReplacementOrderRequest $request): PlacedOrder
    {
        return DB::transaction(function () use ($request): PlacedOrder {
            $placedAt = now();
            $orderNumber = OrderNumber::generate($placedAt);
            $order = Order::query()->create([
                'order_number' => $orderNumber,
                'invoice_number' => OrderNumber::invoiceFor($orderNumber),
                'kind' => OrderKind::Replacement,
                'customer_id' => $request->customerId,
                'customer_name' => $request->customerName,
                'customer_email' => $request->customerEmail,
                'customer_phone' => $request->customerPhone,
                'shipping_address' => $request->shippingAddress,
                'payment_method' => PaymentMethod::Cod,
                'status' => OrderStatus::Confirmed,
                'subtotal' => 0,
                'discount_total' => 0,
                'shipping_fee' => 0,
                'total' => 0,
                'expires_at' => null,
                'placed_at' => $placedAt,
            ]);

            foreach ($request->lines as $line) {
                $original = $line['unit_price'] * $line['quantity'];
                $order->items()->create([
                    'product_variant_id' => $line['variant_id'],
                    'sku' => $line['sku'],
                    'product_name' => $line['name'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount_amount' => $original,
                    'line_total' => 0,
                ]);
            }

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'transition' => OrderTransition::PlaceCod,
                'from_status' => null,
                'to_status' => OrderStatus::Confirmed,
                'actor_type' => ActorType::Admin,
                'actor_id' => $request->actorId,
                'reason' => $request->reason ?? 'Order pengganti untuk retur '.$request->returnNumber,
                'created_at' => $placedAt,
            ]);

            return new PlacedOrder($order->id, $order->order_number, '');
        }, 3);
    }
}
