<?php

namespace App\Modules\Shipping\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Order\Domain\Order;
use App\Modules\Shipping\Domain\Shipment;
use App\Modules\Shipping\Http\Resources\CustomerTrackingResource;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class CustomerTrackingController extends Controller
{
    public function show(Request $request, Order $order): Response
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
        ]);
    }
}
