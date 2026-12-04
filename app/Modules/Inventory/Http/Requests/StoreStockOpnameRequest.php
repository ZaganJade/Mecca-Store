<?php

namespace App\Modules\Inventory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form hitung fisik opname. Setiap baris wajib merujuk SKU yang ada (BRULE-23).
 */
class StoreStockOpnameRequest extends FormRequest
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
            'notes' => ['nullable', 'string', 'max:500'],
            'counts' => ['required', 'array', 'min:1'],
            'counts.*' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'counts.required' => 'Isi minimal satu baris hitung fisik.',
            'counts.min' => 'Isi minimal satu baris hitung fisik.',
            'counts.*.integer' => 'Stok fisik harus bilangan bulat.',
            'counts.*.min' => 'Stok fisik tidak boleh negatif.',
        ];
    }
}
