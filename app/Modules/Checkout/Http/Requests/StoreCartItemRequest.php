<?php

namespace App\Modules\Checkout\Http\Requests;

use App\Modules\Checkout\Domain\CartItem;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi penambahan SKU ke cart (AC-3.1). Ketersediaan stok dan
 * perubahan harga divalidasi pada Story 3.2.
 */
class StoreCartItemRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'product_variant_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.CartItem::MAX_QTY],
        ];
    }
}
