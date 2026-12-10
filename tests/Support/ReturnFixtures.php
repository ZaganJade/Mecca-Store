<?php

namespace Tests\Support;

use App\Models\User;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Order\Domain\ActorType;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\OrderTransition;
use App\Modules\Return\Actions\ApplyReturnTransition;
use App\Modules\Return\Actions\SubmitReturn;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnTransition;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;

/** Fixture terisolasi untuk guard window/qty; alur HTTP penuh diuji terpisah. */
final class ReturnFixtures
{
    public static function delivered(User $customer, int $quantity = 2, ?CarbonImmutable $deliveredAt = null, ?ProductVariant $variant = null): Order
    {
        $order = Order::factory()->create(['customer_id' => $customer->id, 'status' => OrderStatus::Delivered]);
        $sku = $variant ?? ProductVariant::factory()->create();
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

    /** Fixture state lengkap melalui Actions pemilik; listener tidak dipanggil manual. */
    public static function received(User $admin, ProductVariant $variant, int $quantity = 1): ReturnCase
    {
        $customer = User::factory()->create();
        $order = self::delivered($customer, $quantity, variant: $variant);
        $case = app(SubmitReturn::class)->handle($customer, $order->order_number, self::submission($order, $quantity), [
            UploadedFile::fake()->image('fixture.jpg'),
        ]);
        self::receive($case, $admin, $customer);

        return $case->refresh();
    }

    public static function receive(ReturnCase $case, User $admin, User $customer): void
    {
        $transitions = app(ApplyReturnTransition::class);
        $transitions->handle($case->id, ReturnTransition::Approve, $admin, [
            'resolution' => 'replacement', 'requires_physical_return' => true, 'deadline' => now()->addDay()->toIso8601String(),
        ]);
        $transitions->handle($case->id, ReturnTransition::ShipBack, $customer, ['awb' => 'RET-FIXTURE']);
        $transitions->handle($case->id, ReturnTransition::Receive, $admin);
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
