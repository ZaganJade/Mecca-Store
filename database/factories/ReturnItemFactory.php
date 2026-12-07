<?php

namespace Database\Factories;

use App\Modules\Order\Domain\Order;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReturnItem> */
class ReturnItemFactory extends Factory
{
    protected $model = ReturnItem::class;

    public function definition(): array
    {
        return [
            'return_id' => ReturnCase::factory(),
            'order_item_id' => function (array $attributes): int {
                $case = ReturnCase::query()->whereKey($attributes['return_id'])->firstOrFail();

                return Order::query()->findOrFail($case->order_id)->items()->create([
                    'sku' => 'FIXTURE', 'product_name' => 'Fixture', 'quantity' => 1,
                    'unit_price' => 100_000, 'line_total' => 100_000,
                ])->id;
            },
            'product_variant_id' => null, 'sku' => 'FIXTURE', 'product_name' => 'Fixture',
            'quantity' => 1, 'eligible_item_amount' => 100_000,
        ];
    }
}
