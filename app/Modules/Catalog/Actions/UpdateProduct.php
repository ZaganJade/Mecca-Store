<?php

namespace App\Modules\Catalog\Actions;

<<<<<<< HEAD
use App\Modules\Catalog\Domain\Product;
use Illuminate\Support\Facades\DB;

final class UpdateProduct
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data): Product {
=======
use App\Models\User;
use App\Modules\Catalog\Domain\Product;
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
        Gate::forUser($actor)->authorize('access-admin');

        return DB::transaction(function () use ($actor, $product, $data): Product {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);
            $before = $product->only($product->getFillable());

>>>>>>> origin/main
            $product->fill([
                'category_id' => $data['category_id'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'status' => $data['status'],
            ])->save();

<<<<<<< HEAD
            return $product->refresh();
=======
            $product->refresh();
            $this->audit->record($actor, 'updated', $product, $before);

            return $product;
>>>>>>> origin/main
        });
    }
}
