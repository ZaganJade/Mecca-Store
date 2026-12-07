<?php

namespace App\Modules\Pricing\Http\Requests;

use App\Modules\Administration\Contracts\Settings;
use App\Modules\Pricing\Domain\PriceChannel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublishSkuPriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(Settings $settings): array
    {
        /** @var list<array{code?: string}> $rawLevels */
        $rawLevels = (array) $settings->get('agent.levels', []);
        $levelCodes = array_values(array_filter(array_map(
            static fn (array $row): string => (string) ($row['code'] ?? ''),
            $rawLevels,
        )));

        $isAgent = $this->input('channel') === PriceChannel::Agent->value;

        return [
            'channel' => ['required', 'string', Rule::in(array_map(
                static fn (PriceChannel $channel): string => $channel->value,
                PriceChannel::cases(),
            ))],
            'agent_level_code' => [
                $isAgent ? 'required' : 'nullable',
                'string',
                ...($isAgent && $levelCodes !== [] ? [Rule::in($levelCodes)] : []),
            ],
            'price' => ['required', 'integer', 'min:1'],
            'effective_from' => ['required', 'date', 'after_or_equal:'.now()->setTimezone('Asia/Jakarta')->format('Y-m-d')],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
