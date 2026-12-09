<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Category;
use App\Modules\Identity\Contracts\Permission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class DeactivateCategory
{
    public function __construct(private readonly RecordCatalogChange $audit) {}

    public function handle(User $actor, Category $category): Category
    {
        Gate::forUser($actor)->authorize(Permission::CatalogManage->value);

        return DB::transaction(function () use ($actor, $category): Category {
            $category = Category::query()->lockForUpdate()->findOrFail($category->id);
            $before = $category->only($category->getFillable());

            $category->forceFill(['status' => CatalogStatus::Inactive])->save();

            $category->refresh();
            $this->audit->record($actor, 'deactivated', $category, $before);

            return $category;
        });
    }
}
