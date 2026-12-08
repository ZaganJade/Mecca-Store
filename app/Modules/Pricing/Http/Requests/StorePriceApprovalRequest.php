<?php

namespace App\Modules\Pricing\Http\Requests;

use App\Modules\Pricing\Domain\PriceChannel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePriceApprovalRequest extends FormRequest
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
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'channel' => ['required', 'string', Rule::in(array_map(
                static fn (PriceChannel $channel): string => $channel->value,
                PriceChannel::cases(),
            ))],
            'proposed_price' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
