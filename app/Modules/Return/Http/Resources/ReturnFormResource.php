<?php

namespace App\Modules\Return\Http\Resources;

use App\Modules\Order\Contracts\ReturnOrderSnapshot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReturnFormResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var ReturnOrderSnapshot $order */
        $order = $this->resource['order'];

        return [
            'order_number' => $order->number,
            'window_expires_at' => $this->resource['expires']->toIso8601String(),
            'items' => array_map(fn (array $item): array => [
                'id' => $item['id'], 'sku' => $item['sku'], 'name' => $item['name'],
                'eligible_quantity' => $this->resource['quantities'][$item['id']],
            ], $order->items),
        ];
    }
}
