<?php

namespace App\Modules\Shipping\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Order\Contracts\OrderCancellations;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Exceptions\InvalidOrderTransition;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Payment\Contracts\OrderPaymentLookup;
use App\Modules\Shipping\Actions\HandoverShipment;
use App\Modules\Shipping\Actions\PackAndCreateShipment;
use App\Modules\Shipping\Actions\RecordDeliveryOutcome;
use App\Modules\Shipping\Actions\StartOrderFulfillment;
use App\Modules\Shipping\Actions\SyncShipmentTracking;
use App\Modules\Shipping\Actions\UpdateManualAwb;
use App\Modules\Shipping\Domain\Exceptions\FulfillmentNotAllowed;
use App\Modules\Shipping\Domain\Exceptions\InvalidShipmentTransition;
use App\Modules\Shipping\Domain\Shipment;
use App\Modules\Shipping\Http\Resources\FulfillmentOrderResource;
use App\Support\ProviderException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class FulfillmentController extends Controller
{
    public function index(Request $request, OrderPaymentLookup $paymentLookup): Response
    {
        $statusFilter = $request->string('status')->toString();

        $fulfillmentStatuses = [
            OrderStatus::Confirmed->value,
            OrderStatus::Processing->value,
            OrderStatus::Packed->value,
            OrderStatus::Shipped->value,
            OrderStatus::Delivered->value,
            OrderStatus::DeliveryFailed->value,
            OrderStatus::ReturningToSender->value,
            OrderStatus::ReturnedToSender->value,
        ];

        $query = Order::query()
            ->whereIn('status', $fulfillmentStatuses)
            ->latest('id');

        if ($statusFilter !== '' && in_array($statusFilter, $fulfillmentStatuses, true)) {
            $query->where('status', $statusFilter);
        }

        $orders = $query->paginate(15)->withQueryString();
        $orderIds = $orders->getCollection()->pluck('id')->all();

        $shipmentsByOrderId = Shipment::query()
            ->whereIn('order_id', $orderIds)
            ->get()
            ->keyBy('order_id');

        $items = [];
        foreach ($orders->getCollection() as $order) {
            /** @var Shipment|null $shipment */
            $shipment = $shipmentsByOrderId->get($order->id);
            $items[] = (new FulfillmentOrderResource(
                orderModel: $order,
                shipment: $shipment,
                paymentStatus: $paymentLookup->latestStatus($order->id),
            ))->resolve($request);
        }

        return Inertia::render('admin/shipping/fulfillment', [
            'orders' => $items,
            'filters' => [
                'status' => $statusFilter,
            ],
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'previous_url' => $orders->previousPageUrl(),
                'next_url' => $orders->nextPageUrl(),
            ],
            'summary' => [
                'confirmed' => Order::query()->where('status', OrderStatus::Confirmed)->count(),
                'processing' => Order::query()->where('status', OrderStatus::Processing)->count(),
                'packed' => Order::query()->where('status', OrderStatus::Packed)->count(),
                'shipped' => Order::query()->where('status', OrderStatus::Shipped)->count(),
                'delivery_failed' => Order::query()->where('status', OrderStatus::DeliveryFailed)->count(),
            ],
        ]);
    }

    public function startProcessing(Request $request, Order $order, StartOrderFulfillment $action): RedirectResponse
    {
        try {
            $action->handle($order, $this->resolveActor($request), $request->ip());
        } catch (InvalidOrderTransition|FulfillmentNotAllowed $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', sprintf('Pesanan %s mulai diproses (processing).', $order->order_number));
    }

    public function pack(Request $request, Order $order, PackAndCreateShipment $action): RedirectResponse
    {
        /** @var array{courier: string, service?: string|null, packing_notes?: string|null} $validated */
        $validated = $request->validate([
            'courier' => ['required', 'string', 'max:50'],
            'service' => ['nullable', 'string', 'max:50'],
            'packing_notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $shipment = $action->handle(
                order: $order,
                courier: $validated['courier'],
                service: $validated['service'] ?? 'REG',
                packingNotes: $validated['packing_notes'] ?? null,
                actor: $this->resolveActor($request),
                ipAddress: $request->ip(),
            );
        } catch (InvalidOrderTransition|FulfillmentNotAllowed|ProviderException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', sprintf('Pesanan %s dikemas & label dibuat (AWB: %s).', $order->order_number, $shipment->awb ?? '-'));
    }

    public function ship(Request $request, Order $order, HandoverShipment $action): RedirectResponse
    {
        /** @var array{handover_notes?: string|null} $validated */
        $validated = $request->validate([
            'handover_notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $action->handle(
                order: $order,
                handoverNotes: $validated['handover_notes'] ?? null,
                actor: $this->resolveActor($request),
                ipAddress: $request->ip(),
            );
        } catch (InvalidOrderTransition|InvalidShipmentTransition|FulfillmentNotAllowed $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', sprintf('Pesanan %s diserahkan ke kurir (shipped).', $order->order_number));
    }

    public function deliver(Request $request, Order $order, RecordDeliveryOutcome $action): RedirectResponse
    {
        /** @var array{notes?: string|null} $validated */
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $action->deliver($order, $this->resolveActor($request), $validated['notes'] ?? null, $request->ip());
        } catch (InvalidOrderTransition|InvalidShipmentTransition|FulfillmentNotAllowed $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', sprintf('Pesanan %s ditandai terkirim (delivered).', $order->order_number));
    }

    public function failDelivery(Request $request, Order $order, RecordDeliveryOutcome $action): RedirectResponse
    {
        /** @var array{reason: string} $validated */
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $action->failDelivery($order, $validated['reason'], $this->resolveActor($request), $request->ip());
        } catch (InvalidOrderTransition|InvalidShipmentTransition|FulfillmentNotAllowed $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', sprintf('Pengiriman pesanan %s ditandai gagal (delivery_failed).', $order->order_number));
    }

    public function reship(Request $request, Order $order, RecordDeliveryOutcome $action): RedirectResponse
    {
        /** @var array{notes?: string|null} $validated */
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $action->reship($order, $validated['notes'] ?? null, $this->resolveActor($request), $request->ip());
        } catch (InvalidOrderTransition|InvalidShipmentTransition|FulfillmentNotAllowed $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', sprintf('Pesanan %s dikirim ulang (shipped).', $order->order_number));
    }

    public function returnToSender(Request $request, Order $order, RecordDeliveryOutcome $action): RedirectResponse
    {
        /** @var array{reason?: string|null} $validated */
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $action->returnToSender($order, $validated['reason'] ?? null, $this->resolveActor($request), $request->ip());
        } catch (InvalidOrderTransition|InvalidShipmentTransition|FulfillmentNotAllowed $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', sprintf('Pesanan %s dalam perjalanan kembali ke toko (RTS).', $order->order_number));
    }

    public function receiveReturnedPackage(Request $request, Order $order, RecordDeliveryOutcome $action): RedirectResponse
    {
        /** @var array{notes?: string|null} $validated */
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $action->receiveReturnedPackage($order, $validated['notes'] ?? null, $this->resolveActor($request), $request->ip());
        } catch (InvalidOrderTransition|InvalidShipmentTransition|FulfillmentNotAllowed $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', sprintf('Paket RTS pesanan %s telah diterima kembali di toko.', $order->order_number));
    }

    public function cancel(Request $request, Order $order, OrderCancellations $cancellations): RedirectResponse
    {
        /** @var array{reason: string} $validated */
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            // Jalur pembatalan biasa: order yang sudah fulfilled/shipped ditolak (AC-8.7, BRULE-08).
            $cancellations->cancel(
                orderId: $order->id,
                actor: $this->resolveActor($request),
                reason: $validated['reason'],
                ownerException: false,
            );
        } catch (InvalidOrderTransition $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', sprintf('Pesanan %s berhasil dibatalkan.', $order->order_number));
    }

    public function label(string $awb): Response
    {
        /** @var Shipment $shipment */
        $shipment = Shipment::query()->with('order')->where('awb', $awb)->firstOrFail();

        return Inertia::render('admin/shipping/label', [
            'shipment' => [
                'awb' => $shipment->awb,
                'courier' => strtoupper($shipment->courier),
                'service' => $shipment->service,
                'order_number' => $shipment->order->order_number,
                'customer_name' => $shipment->order->customer_name,
                'customer_phone' => $shipment->order->customer_phone,
                'shipping_address' => $shipment->order->shipping_address,
                'payment_method' => $shipment->order->payment_method->value,
                'total' => $shipment->order->total,
                'label_created_at' => $shipment->label_created_at?->toIso8601String(),
            ],
        ]);
    }

    private function resolveActor(Request $request): Actor
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->role === UserRole::Owner) {
            return Actor::owner($user->id);
        }

        return Actor::admin($user->id);
    }

    public function updateAwb(Request $request, Order $order, UpdateManualAwb $action): RedirectResponse
    {
        /** @var array{awb: string, courier?: string|null, service?: string|null} $validated */
        $validated = $request->validate([
            'awb' => ['required', 'string', 'max:100'],
            'courier' => ['nullable', 'string', 'max:50'],
            'service' => ['nullable', 'string', 'max:50'],
        ]);

        try {
            $shipment = $action->handle(
                order: $order,
                awb: $validated['awb'],
                courier: $validated['courier'] ?? null,
                service: $validated['service'] ?? null,
                actor: $this->resolveActor($request),
                ipAddress: $request->ip(),
            );
        } catch (FulfillmentNotAllowed $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', sprintf('Nomor resi pesanan %s diperbarui menjadi %s.', $order->order_number, $shipment->awb ?? '-'));
    }

    public function syncTracking(Order $order, SyncShipmentTracking $action): RedirectResponse
    {
        /** @var Shipment|null $shipment */
        $shipment = Shipment::query()->where('order_id', $order->id)->first();

        if ($shipment === null || $shipment->awb === null) {
            return back()->withErrors(['status' => 'Nomor resi belum tersedia untuk pesanan ini.']);
        }

        try {
            $count = $action->handle($shipment);
        } catch (ProviderException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', sprintf('Sinkronisasi tracking selesai (%d event baru tercatat).', $count));
    }
}
