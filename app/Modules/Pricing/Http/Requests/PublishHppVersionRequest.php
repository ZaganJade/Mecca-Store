<?php

namespace App\Modules\Pricing\Http\Requests;

use App\Modules\Pricing\Domain\HppComponentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublishHppVersionRequest extends FormRequest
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
            'effective_from' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:500'],
            'components' => ['required', 'array', 'min:1', 'max:12'],
            'components.*.component' => ['required', Rule::enum(HppComponentType::class), 'distinct'],
            'components.*.amount' => ['required', 'integer', 'min:0', 'max:100000000'],
            'components.*.label' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'components.*.component.distinct' => 'Setiap jenis komponen hanya boleh diisi sekali.',
            'effective_from.after_or_equal' => 'Tanggal efektif tidak boleh di masa lalu.',
        ];
    }
}
