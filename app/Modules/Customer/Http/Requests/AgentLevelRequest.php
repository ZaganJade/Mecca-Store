<?php

namespace App\Modules\Customer\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AgentLevelRequest extends FormRequest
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
            'label' => ['required', 'string', 'max:60'],
            'discount_bps' => ['required', 'integer', 'min:0', 'max:9000'],
            'min_order_qty' => ['required', 'integer', 'min:1', 'max:10000'],
            'stock_visibility' => ['required', Rule::in(['quantity', 'status'])],
        ];
    }
}
