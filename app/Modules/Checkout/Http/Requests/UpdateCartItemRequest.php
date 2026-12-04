<?php

namespace App\Modules\Checkout\Http\Requests;

use App\Modules\Checkout\Domain\CartItem;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi perubahan jumlah baris cart (AC-3.3).
 */
class UpdateCartItemRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1', 'max:'.CartItem::MAX_QTY],
        ];
    }
}
