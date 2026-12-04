<?php

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\ProductVariant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateProductVariantRequest extends FormRequest
{
    /**
     * Permission admin dipasang bersama story 1.3 (Gate/Policy, AD-5).
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['sku' => Str::upper(trim((string) $this->input('sku')))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $variant = $this->route('variant');

        return [
            'sku' => [
                'required',
                'string',
                'max:64',
                Rule::unique('product_variants', 'sku')->ignore($variant instanceof ProductVariant ? $variant->id : null),
            ],
            'size' => ['nullable', 'string', 'max:32'],
            'color' => ['nullable', 'string', 'max:32'],
            'weight_gram' => ['required', 'integer', 'min:1', 'max:100000'],
            'price_retail' => ['required', 'integer', 'min:0', 'max:999999999'],
            'status' => ['required', Rule::enum(CatalogStatus::class)],
        ];
    }
}
