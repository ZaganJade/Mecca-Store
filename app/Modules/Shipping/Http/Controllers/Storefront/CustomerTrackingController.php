<?php

namespace App\Modules\Shipping\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Order\Domain\Order;
use App\Modules\Shipping\Domain\Shipment;
use App\Modules\Shipping\Http\Resources\CustomerTrackingResource;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class CustomerTrackingController extends Controller
{
    public function show(Request $request, Order $order, Settings $settings): Response
    {
        abort_unless($order->isOwnedBy($request->user()?->id) || $request->hasValidSignature(), 404);

        /** @var Shipment|null $shipment */
        $shipment = Shipment::query()
            ->with('trackingEvents')
            ->where('order_id', $order->id)
            ->first();

        return Inertia::render('storefront/shipping/tracking', [
            'tracking' => (new CustomerTrackingResource($order, $shipment))->resolve($request),
            // Pembuka signed URL (order tamu) tidak diberi tautan detail yang butuh login.
            'detail_url' => $order->isOwnedBy($request->user()?->id) ? route('orders.show', $order) : null,
            'manual_tracking_url' => $this->manualTrackingUrl($shipment, $settings),
        ]);
    }

    /**
     * Fallback tautan lacak manual di situs kurir (UC-009, FR-020). Hanya URL https.
     */
    private function manualTrackingUrl(?Shipment $shipment, Settings $settings): ?string
    {
        if ($shipment === null || $shipment->awb === null || $shipment->awb === '') {
            return null;
        }

        $templates = array_change_key_case((array) $settings->get('shipping.tracking_urls', []), CASE_UPPER);
        $template = $templates[strtoupper($shipment->courier)] ?? null;

        if (! is_string($template) || ! str_starts_with($template, 'https://')) {
            return null;
        }

        return str_replace('{awb}', rawurlencode($shipment->awb), $template);
    }
}
