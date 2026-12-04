<?php

namespace App\Modules\Catalog\Actions;

<<<<<<< HEAD
=======
use App\Models\User;
>>>>>>> origin/main
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Concerns\GeneratesUniqueSlug;
use App\Modules\Catalog\Domain\Product;
use Illuminate\Support\Facades\DB;
<<<<<<< HEAD
=======
use Illuminate\Support\Facades\Gate;
>>>>>>> origin/main

final class CreateProduct
{
    use GeneratesUniqueSlug;

<<<<<<< HEAD
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Product
    {
        return DB::transaction(fn (): Product => Product::query()->create([
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'slug' => $this->uniqueSlug('products', (string) $data['name']),
            'description' => $data['description'] ?? null,
            'status' => $data['status'] ?? CatalogStatus::Active,
        ]));
=======
    public function __construct(private readonly RecordCatalogChange $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, array $data): Product
    {
        Gate::forUser($actor)->authorize('access-admin');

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
>>>>>>> origin/main
    }
}
