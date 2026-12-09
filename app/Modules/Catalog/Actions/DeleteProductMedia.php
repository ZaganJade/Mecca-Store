<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Domain\ProductMedia;
use App\Modules\Catalog\Infrastructure\ProductImageStore;
use App\Modules\Identity\Contracts\Permission;
use Illuminate\Support\Facades\Gate;

final class DeleteProductMedia
{
    public function __construct(
        private readonly ProductImageStore $images,
        private readonly RecordCatalogChange $audit,
    ) {}

    public function handle(User $actor, ProductMedia $media): void
    {
        Gate::forUser($actor)->authorize(Permission::CatalogManage->value);

        $product = $media->product;
        $before = [
            'media_id' => $media->id,
            'path' => $media->path,
            'alt_text' => $media->alt_text,
        ];

        $media->delete();
        $this->images->delete($media->path);

        $this->audit->record($actor, 'media_deleted', $product, $before);
    }
}
