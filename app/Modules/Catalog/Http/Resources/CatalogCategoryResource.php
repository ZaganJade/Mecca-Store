<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Domain\CatalogCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Props kategori katalog publik (AD-9).
 *
 * @mixin CatalogCategory
 */
class CatalogCategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'products_count' => $this->productCount,
        ];
    }
}
