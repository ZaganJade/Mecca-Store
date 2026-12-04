<?php

namespace Database\Factories;

use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Domain\StockBalance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockBalance>
 */
class StockBalanceFactory extends Factory
{
    protected $model = StockBalance::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_variant_id' => ProductVariant::factory(),
            'on_hand' => fake()->numberBetween(5, 50),
            'reserved' => 0,
        ];
    }

    public function soldOut(): static
    {
        return $this->state(fn () => ['on_hand' => 0, 'reserved' => 0]);
    }
}
