<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Concerns\GeneratesUniqueSlug;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Identity\Contracts\Permission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class CreateProduct
{
    use GeneratesUniqueSlug;

    public function __construct(private readonly RecordCatalogChange $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, array $data): Product
    {
        Gate::forUser($actor)->authorize(Permission::CatalogManage->value);

        return DB::transaction(function () use ($actor, $data): Product {
            $product = Product::query()->create([
                'category_id' => $data['category_id'],
                'name' => $data['name'],
                'slug' => $this->uniqueSlug('products', (string) $data['name']),
                'description' => $data['description'] ?? null,
                'status' => $data['status'] ?? CatalogStatus::Active,
            ]);
            $this->audit->record($actor, 'created', $product);

            return $product;
        });
    }
}
