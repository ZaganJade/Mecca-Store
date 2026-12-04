<?php

namespace App\Modules\Catalog\Actions;

<<<<<<< HEAD
use App\Modules\Catalog\Domain\Category;
use Illuminate\Support\Facades\DB;

final class UpdateCategory
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Category $category, array $data): Category
    {
        return DB::transaction(function () use ($category, $data): Category {
=======
use App\Models\User;
use App\Modules\Catalog\Domain\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class UpdateCategory
{
    public function __construct(private readonly RecordCatalogChange $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, Category $category, array $data): Category
    {
        Gate::forUser($actor)->authorize('access-admin');

        return DB::transaction(function () use ($actor, $category, $data): Category {
            $category = Category::query()->lockForUpdate()->findOrFail($category->id);
            $before = $category->only($category->getFillable());

>>>>>>> origin/main
            $category->fill([
                'name' => $data['name'],
                'status' => $data['status'],
                'sort_order' => $data['sort_order'] ?? $category->sort_order,
            ])->save();

<<<<<<< HEAD
            return $category->refresh();
=======
            $category->refresh();
            $this->audit->record($actor, 'updated', $category, $before);

            return $category;
>>>>>>> origin/main
        });
    }
}
