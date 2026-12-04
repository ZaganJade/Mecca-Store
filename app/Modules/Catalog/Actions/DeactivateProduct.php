<?php

namespace App\Modules\Catalog\Actions;

<<<<<<< HEAD
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Product;
use Illuminate\Support\Facades\DB;

final class DeactivateProduct
{
    public function handle(Product $product): Product
    {
        return DB::transaction(function () use ($product): Product {
            $product->forceFill(['status' => CatalogStatus::Inactive])->save();

            return $product->refresh();
=======
use App\Models\User;
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class DeactivateProduct
{
    public function __construct(private readonly RecordCatalogChange $audit) {}

    public function handle(User $actor, Product $product): Product
    {
        Gate::forUser($actor)->authorize('access-admin');

        return DB::transaction(function () use ($actor, $product): Product {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);
            $before = $product->only($product->getFillable());

            $product->forceFill(['status' => CatalogStatus::Inactive])->save();

            $product->refresh();
            $this->audit->record($actor, 'deactivated', $product, $before);

            return $product;
>>>>>>> origin/main
        });
    }
}
