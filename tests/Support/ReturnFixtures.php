<?php

namespace Tests\Support;

use App\Models\User;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Order\Domain\ActorType;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\OrderTransition;
use Carbon\CarbonImmutable;

/** Fixture terisolasi untuk guard window/qty; alur HTTP penuh diuji terpisah. */
final class ReturnFixtures
{
    public static function delivered(User $customer, int $quantity = 2, ?CarbonImmutable $deliveredAt = null): Order
    {
        $order = Order::factory()->create(['customer_id' => $customer->id, 'status' => OrderStatus::Delivered]);
        $sku = ProductVariant::factory()->create();
        $order->items()->create([
            'product_variant_id' => $sku->id, 'sku' => $sku->sku, 'product_name' => 'Fixture item',
            'quantity' => $quantity, 'unit_price' => 100_000, 'discount_amount' => 0, 'line_total' => 100_000 * $quantity,
        ]);
        $order->statusHistories()->create([
            'transition' => OrderTransition::Deliver, 'from_status' => OrderStatus::Shipped,
            'to_status' => OrderStatus::Delivered, 'actor_type' => ActorType::System,
            'actor_id' => null, 'created_at' => $deliveredAt ?? CarbonImmutable::now(),
        ]);

        return $order;
    }

    /** @return array<string, mixed> */
    public static function submission(Order $order, int $quantity = 1): array
    {
        return [
            'items' => [['order_item_id' => $order->items()->sole()->id, 'quantity' => $quantity]],
            'reason_code' => 'defective', 'reason' => 'Fixture jahitan rusak', 'requested_resolution' => 'replacement',
        ];
    }
}
