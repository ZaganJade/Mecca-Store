<?php

namespace App\Modules\Customer\Http\Requests;

use App\Modules\Customer\Domain\AgentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AgentDecisionRequest extends FormRequest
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
        $activating = $this->input('status') === AgentStatus::Active->value;

        return [
            'status' => ['required', Rule::enum(AgentStatus::class)],
            'reason' => ['nullable', 'string', 'max:500', Rule::requiredIf(in_array($this->input('status'), ['rejected', 'suspended'], true))],
            'level' => [Rule::requiredIf($activating), 'nullable', 'string', 'max:30'],
            'min_order_qty' => [Rule::requiredIf($activating), 'nullable', 'integer', 'min:1', 'max:10000'],
            'effective_from' => [Rule::requiredIf($activating), 'nullable', 'date_format:Y-m-d'],
        ];
    }
}
