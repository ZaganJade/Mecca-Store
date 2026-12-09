<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Identity\Contracts\Permission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class DeactivateProduct
{
    public function __construct(private readonly RecordCatalogChange $audit) {}

    public function handle(User $actor, Product $product): Product
    {
        Gate::forUser($actor)->authorize(Permission::CatalogManage->value);

        return DB::transaction(function () use ($actor, $product): Product {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);
            $before = $product->only($product->getFillable());

            $product->forceFill(['status' => CatalogStatus::Inactive])->save();

            $product->refresh();
            $this->audit->record($actor, 'deactivated', $product, $before);

            return $product;
        });
    }
}
