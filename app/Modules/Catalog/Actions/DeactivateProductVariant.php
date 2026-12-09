<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Identity\Contracts\Permission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class DeactivateProductVariant
{
    public function __construct(private readonly RecordCatalogChange $audit) {}

    public function handle(User $actor, ProductVariant $variant): ProductVariant
    {
        Gate::forUser($actor)->authorize(Permission::CatalogManage->value);

        return DB::transaction(function () use ($actor, $variant): ProductVariant {
            $variant = ProductVariant::query()->lockForUpdate()->findOrFail($variant->id);
            $before = $variant->only($variant->getFillable());

            $variant->forceFill(['status' => CatalogStatus::Inactive])->save();
            $variant->refresh();
            $this->audit->record($actor, 'variant_deactivated', $variant->product, $before);

            return $variant;
        });
    }
}
