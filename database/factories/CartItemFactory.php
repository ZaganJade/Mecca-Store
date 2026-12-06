<?php

namespace Database\Factories;

use App\Modules\Catalog\Infrastructure\FixtureSkuCatalog;
use App\Modules\Checkout\Domain\Cart;
use App\Modules\Checkout\Domain\CartItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CartItem>
 */
class CartItemFactory extends Factory
{
    protected $model = CartItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cart_id' => Cart::factory(),
            'product_variant_id' => FixtureSkuCatalog::ACTIVE_VARIANT_ID,
            'sku' => 'DBP-MAROON-M',
            'product_name' => 'Dress Batik Parang',
            'variant_label' => 'M / Maroon',
            'qty' => 1,
            'unit_price' => 289_000,
        ];
    }
}
