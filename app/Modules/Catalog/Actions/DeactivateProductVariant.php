<?php

namespace App\Modules\Catalog\Actions;

<<<<<<< HEAD
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\ProductVariant;
use Illuminate\Support\Facades\DB;

final class DeactivateProductVariant
{
    public function handle(ProductVariant $variant): ProductVariant
    {
        return DB::transaction(function () use ($variant): ProductVariant {
            $variant->forceFill(['status' => CatalogStatus::Inactive])->save();

            return $variant->refresh();
=======
use App\Models\User;
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class DeactivateProductVariant
{
    public function __construct(private readonly RecordCatalogChange $audit) {}

    public function handle(User $actor, ProductVariant $variant): ProductVariant
    {
        Gate::forUser($actor)->authorize('access-admin');

        return DB::transaction(function () use ($actor, $variant): ProductVariant {
            $variant = ProductVariant::query()->lockForUpdate()->findOrFail($variant->id);
            $before = $variant->only($variant->getFillable());

            $variant->forceFill(['status' => CatalogStatus::Inactive])->save();
            $variant->refresh();
            $this->audit->record($actor, 'variant_deactivated', $variant->product, $before);

            return $variant;
>>>>>>> origin/main
        });
    }
}
