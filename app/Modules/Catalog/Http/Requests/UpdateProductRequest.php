<?php

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    /**
     * Permission admin dipasang bersama story 1.3 (Gate/Policy, AD-5).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => [
                'required',
                'string',
                'max:160',
                Rule::unique('products', 'name')->ignore($product instanceof Product ? $product->id : null),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::enum(CatalogStatus::class)],
        ];
    }
}
