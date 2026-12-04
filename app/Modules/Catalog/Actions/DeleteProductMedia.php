<?php

namespace App\Modules\Catalog\Actions;

<<<<<<< HEAD
use App\Modules\Catalog\Domain\ProductMedia;
use App\Modules\Catalog\Infrastructure\ProductImageStore;

final class DeleteProductMedia
{
    public function __construct(private readonly ProductImageStore $images) {}

    public function handle(ProductMedia $media): void
    {
        $media->delete();
        $this->images->delete($media->path);
=======
use App\Models\User;
use App\Modules\Catalog\Domain\ProductMedia;
use App\Modules\Catalog\Infrastructure\ProductImageStore;
use Illuminate\Support\Facades\Gate;

final class DeleteProductMedia
{
    public function __construct(
        private readonly ProductImageStore $images,
        private readonly RecordCatalogChange $audit,
    ) {}

    public function handle(User $actor, ProductMedia $media): void
    {
        Gate::forUser($actor)->authorize('access-admin');

        $product = $media->product;
        $before = [
            'media_id' => $media->id,
            'path' => $media->path,
            'alt_text' => $media->alt_text,
        ];

        $media->delete();
        $this->images->delete($media->path);

        $this->audit->record($actor, 'media_deleted', $product, $before);
>>>>>>> origin/main
    }
}
