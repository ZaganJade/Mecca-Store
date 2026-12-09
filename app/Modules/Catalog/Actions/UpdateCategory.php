<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Domain\Category;
use App\Modules\Identity\Contracts\Permission;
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
        Gate::forUser($actor)->authorize(Permission::CatalogManage->value);

        return DB::transaction(function () use ($actor, $category, $data): Category {
            $category = Category::query()->lockForUpdate()->findOrFail($category->id);
            $before = $category->only($category->getFillable());

            $category->fill([
                'name' => $data['name'],
                'status' => $data['status'],
                'sort_order' => $data['sort_order'] ?? $category->sort_order,
            ])->save();

            $category->refresh();
            $this->audit->record($actor, 'updated', $category, $before);

            return $category;
        });
    }
}
