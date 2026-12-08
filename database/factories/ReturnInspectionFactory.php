<?php

namespace Database\Factories;

use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Return\Domain\InspectionResult;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnInspection;
use App\Modules\Return\Domain\ReturnItem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<ReturnInspection> */
class ReturnInspectionFactory extends Factory
{
    protected $model = ReturnInspection::class;

    public function definition(): array
    {
        return [
            'return_item_id' => ReturnItem::factory()->state(['product_variant_id' => ProductVariant::factory()]),
            'return_id' => fn (array $attributes): int => ReturnItem::query()->whereKey($attributes['return_item_id'])->firstOrFail()->return_id,
            'return_number' => fn (array $attributes): string => ReturnCase::query()->whereKey($attributes['return_id'])->firstOrFail()->return_number,
            'product_variant_id' => fn (array $attributes): int => ReturnItem::query()->whereKey($attributes['return_item_id'])->firstOrFail()->product_variant_id,
            'quantity' => 1, 'result' => InspectionResult::Layak, 'event_id' => (string) Str::ulid(),
            'notes' => null, 'inspector_id' => null,
        ];
    }
}
