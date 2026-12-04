<?php

namespace App\Modules\Catalog\Actions;

<<<<<<< HEAD
=======
use App\Models\User;
>>>>>>> origin/main
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Category;
use App\Modules\Catalog\Domain\Concerns\GeneratesUniqueSlug;
use Illuminate\Support\Facades\DB;
<<<<<<< HEAD
=======
use Illuminate\Support\Facades\Gate;
>>>>>>> origin/main

final class CreateCategory
{
    use GeneratesUniqueSlug;

<<<<<<< HEAD
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Category
    {
        return DB::transaction(fn (): Category => Category::query()->create([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug('categories', (string) $data['name']),
            'status' => $data['status'] ?? CatalogStatus::Active,
            'sort_order' => $data['sort_order'] ?? 0,
        ]));
=======
    public function __construct(private readonly RecordCatalogChange $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, array $data): Category
    {
        Gate::forUser($actor)->authorize('access-admin');

        return DB::transaction(function () use ($actor, $data): Category {
            $category = Category::query()->create([
                'name' => $data['name'],
                'slug' => $this->uniqueSlug('categories', (string) $data['name']),
                'status' => $data['status'] ?? CatalogStatus::Active,
                'sort_order' => $data['sort_order'] ?? 0,
            ]);
            $this->audit->record($actor, 'created', $category);

            return $category;
        });
>>>>>>> origin/main
    }
}
