<?php

namespace App\Modules\Checkout\Http\Resources;

use App\Modules\Shipping\Contracts\ShippingRate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CheckoutPreviewResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $data = $this->resource;

        return [
            'lines' => array_map(fn (array $line): array => array_intersect_key($line, array_flip([
                'sku_id', 'sku', 'product_name', 'variant_label', 'quantity', 'unit_price',
                'discount_amount', 'line_total',
            ])), $data['lines']),
            'subtotal' => $data['subtotal'], 'discount_total' => $data['discount_total'],
            'shipping_fee' => $data['shipping_fee'], 'total' => $data['total'],
            'voucher_codes' => $data['voucher_codes'],
            'rates' => array_map(fn (ShippingRate $rate): array => [
                'courier' => $rate->courier, 'service' => $rate->service, 'cost' => $rate->cost, 'etd_days' => $rate->etdDays,
                'cod_eligible' => $data['cod_by_rate'][$rate->courier][$rate->service] ?? false,
            ], $data['rates']),
            'cod_eligible' => $data['cod_eligible'],
        ];
    }
}
