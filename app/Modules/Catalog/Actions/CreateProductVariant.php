<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Identity\Contracts\Permission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class CreateProductVariant
{
    public function __construct(private readonly RecordCatalogChange $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, int $productId, array $data): ProductVariant
    {
        Gate::forUser($actor)->authorize(Permission::CatalogManage->value);

        return DB::transaction(function () use ($actor, $productId, $data): ProductVariant {
            $variant = ProductVariant::query()->create([
                'product_id' => $productId,
                'sku' => $data['sku'],
                'size' => $data['size'] ?? null,
                'color' => $data['color'] ?? null,
                'weight_gram' => $data['weight_gram'],
                'price_retail' => $data['price_retail'],
                'status' => $data['status'] ?? CatalogStatus::Active,
            ]);
            $this->audit->record($actor, 'variant_created', $variant->product, $variant->only($variant->getFillable()));

            return $variant;
        });
    }
}
