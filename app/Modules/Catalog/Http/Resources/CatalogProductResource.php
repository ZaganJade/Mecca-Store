<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Domain\CatalogProduct;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Props daftar produk katalog publik (AD-9).
 *
 * @mixin CatalogProduct
 */
class CatalogProductResource extends JsonResource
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
            'description' => $this->description,
            'category_id' => $this->categoryId,
            'category_name' => $this->categoryName,
            'category_slug' => $this->categorySlug,
            'price' => $this->price,
            'image_url' => $this->imageUrl,
            // Detail produk dimiliki Story 2.4; URL ini mengikuti route `products.show`.
            'url' => '/products/'.$this->slug,
        ];
    }
}
