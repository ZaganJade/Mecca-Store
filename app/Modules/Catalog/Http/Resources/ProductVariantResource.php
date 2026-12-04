<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Domain\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ProductVariant
 */
class ProductVariantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'sku' => $this->sku,
            'size' => $this->size,
            'color' => $this->color,
            'weight_gram' => $this->weight_gram,
            'price_retail' => $this->price_retail,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
        ];
    }
}
