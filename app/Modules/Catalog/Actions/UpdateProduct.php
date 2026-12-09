<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Identity\Contracts\Permission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class UpdateProduct
{
    public function __construct(private readonly RecordCatalogChange $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, Product $product, array $data): Product
    {
        Gate::forUser($actor)->authorize(Permission::CatalogManage->value);

        return DB::transaction(function () use ($actor, $product, $data): Product {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);
            $before = $product->only($product->getFillable());

            $product->fill([
                'category_id' => $data['category_id'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'status' => $data['status'],
            ])->save();

            $product->refresh();
            $this->audit->record($actor, 'updated', $product, $before);

            return $product;
        });
    }
}
