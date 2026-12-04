<?php

namespace App\Modules\Catalog\Actions;

<<<<<<< HEAD
=======
use App\Models\User;
>>>>>>> origin/main
use App\Modules\Catalog\Domain\Product;
use App\Modules\Catalog\Domain\ProductMedia;
use App\Modules\Catalog\Infrastructure\ProductImageStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
<<<<<<< HEAD
=======
use Illuminate\Support\Facades\Gate;
>>>>>>> origin/main
use Throwable;

final class StoreProductMedia
{
<<<<<<< HEAD
    public function __construct(private readonly ProductImageStore $images) {}

    public function handle(Product $product, UploadedFile $file, ?string $altText): ProductMedia
    {
        $path = $this->images->store($product->id, $file);

        try {
            return DB::transaction(function () use ($product, $path, $altText): ProductMedia {
=======
    public function __construct(
        private readonly ProductImageStore $images,
        private readonly RecordCatalogChange $audit,
    ) {}

    public function handle(User $actor, Product $product, UploadedFile $file, ?string $altText): ProductMedia
    {
        Gate::forUser($actor)->authorize('access-admin');

        $path = $this->images->store($product->id, $file);

        try {
            $media = DB::transaction(function () use ($product, $path, $altText): ProductMedia {
>>>>>>> origin/main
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
<<<<<<< HEAD
=======

        $this->audit->record($actor, 'media_uploaded', $product, [
            'media_id' => $media->id,
            'path' => $media->path,
            'alt_text' => $media->alt_text,
        ]);

        return $media;
>>>>>>> origin/main
    }
}
