<?php

namespace App\Modules\Shipping\Infrastructure;

use App\Modules\Administration\Contracts\Settings;
use App\Modules\Shipping\Contracts\ShipmentRequest;
use App\Modules\Shipping\Contracts\ShipmentResult;
use App\Modules\Shipping\Contracts\ShippingPort;
use App\Modules\Shipping\Contracts\ShippingQuoteRequest;
use App\Modules\Shipping\Contracts\ShippingRate;
use App\Support\ProviderException;

/** Tarif fixture PRD §12A, tanpa jaringan. Tidak menentukan kebijakan produksi. */
final class MockShipping implements ShippingPort
{
    public function __construct(private readonly Settings $settings) {}

    public function quote(ShippingQuoteRequest $request): array
    {
        if ($request->weightGram < 1 || $request->itemsValue < 0
            || trim($request->origin) === '' || trim($request->destinationArea) === '') {
            throw new ProviderException('shipping_invalid_input', false);
        }

        $rates = $this->settings->get('shipping.mock_rates');
        $couriers = $this->settings->get('shipping.couriers', []);
        if (! is_array($rates) || ! is_array($couriers)) {
            throw new ProviderException('shipping_not_configured', false);
        }

        $key = $request->origin === $request->destinationArea ? 'same_area_per_kg' : 'other_area_per_kg';
        $perKg = $rates[$key] ?? null;
        $expressBps = $rates['express_multiplier_bps'] ?? null;
        if (! is_int($perKg) || $perKg <= 0 || ! is_int($expressBps) || $expressBps <= 0
            || ! is_string($rates['regular_etd_days'] ?? null) || ! is_string($rates['express_etd_days'] ?? null)) {
            throw new ProviderException('shipping_not_configured', false);
        }

        // Pembulatan ke atas per kg; seluruh nominal dan multiplier integer (AD-10).
        $kilograms = intdiv($request->weightGram - 1, 1000) + 1;
        if ($kilograms > intdiv(intdiv(PHP_INT_MAX - 5000, $perKg), $expressBps)) {
            throw new ProviderException('shipping_invalid_input', false);
        }
        $base = $kilograms * $perKg;
        $result = [];
        if (in_array('MOCK-REG', $couriers, true)) {
            $result[] = new ShippingRate('MOCK-REG', 'REG', $base, $rates['regular_etd_days']);
        }
        if (in_array('MOCK-EXPRESS', $couriers, true)) {
            $result[] = new ShippingRate('MOCK-EXPRESS', 'EXPRESS', intdiv($base * $expressBps + 5000, 10000), $rates['express_etd_days']);
        }

        return $result;
    }

    public function createShipment(ShipmentRequest $request): ShipmentResult
    {
        if ($request->idempotencyKey === '' || preg_match('/\A[A-Za-z0-9-]{1,100}\z/', $request->orderNumber) !== 1) {
            throw new ProviderException('shipping_invalid_input', false);
        }

        // Hasil sama untuk retry order yang sama; tidak membuat pengiriman eksternal.
        $awb = 'MOCK-'.$request->orderNumber;

        return new ShipmentResult($awb, '/admin/shipping/labels/'.$awb);
    }
}
