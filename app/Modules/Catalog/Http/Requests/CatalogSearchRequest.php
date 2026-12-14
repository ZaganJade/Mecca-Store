<?php

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Domain\CatalogSort;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi parameter katalog publik (SEC-05). Halaman ini dapat diakses guest.
 */
class CatalogSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:120'],
            'sort' => ['nullable', Rule::in(CatalogSort::values())],
            'page' => ['nullable', 'integer', 'min:1'],
            'size' => ['nullable', 'string', 'max:32'],
            'color' => ['nullable', 'string', 'max:32'],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0', Rule::when($this->filled('min_price'), ['gte:min_price'])],
        ];
    }
}
