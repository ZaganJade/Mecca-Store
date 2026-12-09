<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Identity\Contracts\Permission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class UpdateProductVariant
{
    public function __construct(private readonly RecordCatalogChange $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, ProductVariant $variant, array $data): ProductVariant
    {
        Gate::forUser($actor)->authorize(Permission::CatalogManage->value);

        return DB::transaction(function () use ($actor, $variant, $data): ProductVariant {
            $variant = ProductVariant::query()->lockForUpdate()->findOrFail($variant->id);
            $before = $variant->only($variant->getFillable());

            $variant->fill([
                'sku' => $data['sku'],
                'size' => $data['size'] ?? null,
                'color' => $data['color'] ?? null,
                'weight_gram' => $data['weight_gram'],
                'price_retail' => $data['price_retail'],
                'status' => $data['status'],
            ])->save();

            $variant->refresh();
            $this->audit->record($actor, 'variant_updated', $variant->product, $before);

            return $variant;
        });
    }
}
