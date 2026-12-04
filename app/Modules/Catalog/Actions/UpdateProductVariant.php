<?php

namespace App\Modules\Catalog\Actions;

<<<<<<< HEAD
use App\Modules\Catalog\Domain\ProductVariant;
use Illuminate\Support\Facades\DB;

final class UpdateProductVariant
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(ProductVariant $variant, array $data): ProductVariant
    {
        return DB::transaction(function () use ($variant, $data): ProductVariant {
=======
use App\Models\User;
use App\Modules\Catalog\Domain\ProductVariant;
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
        Gate::forUser($actor)->authorize('access-admin');

        return DB::transaction(function () use ($actor, $variant, $data): ProductVariant {
            $variant = ProductVariant::query()->lockForUpdate()->findOrFail($variant->id);
            $before = $variant->only($variant->getFillable());

>>>>>>> origin/main
            $variant->fill([
                'sku' => $data['sku'],
                'size' => $data['size'] ?? null,
                'color' => $data['color'] ?? null,
                'weight_gram' => $data['weight_gram'],
                'price_retail' => $data['price_retail'],
                'status' => $data['status'],
            ])->save();

<<<<<<< HEAD
            return $variant->refresh();
=======
            $variant->refresh();
            $this->audit->record($actor, 'variant_updated', $variant->product, $before);

            return $variant;
>>>>>>> origin/main
        });
    }
}
