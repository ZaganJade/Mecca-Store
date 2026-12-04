<?php

namespace Database\Factories;

use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Catalog\Domain\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    protected $model = ProductVariant::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'sku' => Str::upper(fake()->unique()->bothify('MCK-####-??')),
            'size' => fake()->randomElement(['S', 'M', 'L', 'XL']),
            'color' => fake()->randomElement(['Hitam', 'Putih', 'Maroon', 'Navy']),
            'weight_gram' => fake()->numberBetween(100, 2000),
            'price_retail' => fake()->numberBetween(50_000, 500_000),
            'status' => CatalogStatus::Active,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['status' => CatalogStatus::Inactive]);
    }
}
