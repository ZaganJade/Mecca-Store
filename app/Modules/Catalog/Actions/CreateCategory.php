<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Category;
use App\Modules\Catalog\Domain\Concerns\GeneratesUniqueSlug;
use App\Modules\Identity\Contracts\Permission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class CreateCategory
{
    use GeneratesUniqueSlug;

    public function __construct(private readonly RecordCatalogChange $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, array $data): Category
    {
        Gate::forUser($actor)->authorize(Permission::CatalogManage->value);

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
    }
}
