<?php

namespace App\Modules\Customer\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AgentRulesRequest extends FormRequest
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
            'level' => ['required', 'string', 'max:30'],
            'min_order_qty' => ['required', 'integer', 'min:1', 'max:10000'],
            'effective_from' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
