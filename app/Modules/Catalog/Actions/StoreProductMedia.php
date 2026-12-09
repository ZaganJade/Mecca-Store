<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Catalog\Domain\ProductMedia;
use App\Modules\Catalog\Infrastructure\ProductImageStore;
use App\Modules\Identity\Contracts\Permission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Throwable;

final class StoreProductMedia
{
    public function __construct(
        private readonly ProductImageStore $images,
        private readonly RecordCatalogChange $audit,
    ) {}

    public function handle(User $actor, Product $product, UploadedFile $file, ?string $altText): ProductMedia
    {
        Gate::forUser($actor)->authorize(Permission::CatalogManage->value);

        $path = $this->images->store($product->id, $file);

        try {
            $media = DB::transaction(function () use ($product, $path, $altText): ProductMedia {
                $nextOrder = (int) $product->media()->max('sort_order') + 1;

                return ProductMedia::query()->create([
                    'product_id' => $product->id,
                    'path' => $path,
                    'alt_text' => $altText,
                    'sort_order' => $nextOrder,
                ]);
            });
        } catch (Throwable $exception) {
            $this->images->delete($path);

            throw $exception;
        }

        $this->audit->record($actor, 'media_uploaded', $product, [
            'media_id' => $media->id,
            'path' => $media->path,
            'alt_text' => $media->alt_text,
        ]);

        return $media;
    }
}
