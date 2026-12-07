<?php

namespace App\Modules\Order\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Order\Contracts\OrderCancellations;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Exceptions\InvalidOrderTransition;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Order\Http\Requests\CancelOrderRequest;
use App\Modules\Order\Http\Resources\OrderResource;
use App\Modules\Order\Http\Resources\OrderSummaryResource;
use App\Modules\Order\Http\Support\OrderActors;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Riwayat, detail, konfirmasi, dan invoice order milik pelanggan (FR-016, FR-017, UC-008).
 *
 * Pelanggan hanya melihat order miliknya (FSD 2.4). Order tamu dibuka lewat
 * signed URL yang diberikan saat checkout selesai.
 */
class CustomerOrderController extends Controller
{
    public function index(Request $request): Response
    {
        $orders = Order::query()
            ->where('customer_id', $request->user()?->id)
            ->withCount('items')
            ->latest('placed_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('storefront/order/index', [
            'orders' => OrderSummaryResource::collection($orders->getCollection())->resolve(),
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function show(Request $request, Order $order): Response
    {
        $this->ensureCanView($request, $order);

        return Inertia::render('storefront/order/show', [
            'order' => $this->detail($order),
            'can_cancel' => OrderActors::customerCanCancel($order),
        ]);
    }

    /**
     * Pelanggan hanya dapat membatalkan order miliknya sebelum diproses (T-O05, T-O17).
     */
    public function cancel(CancelOrderRequest $request, Order $order, OrderCancellations $cancellations): RedirectResponse
    {
        abort_unless($order->isOwnedBy($request->user()?->id), 404);

        try {
            $cancellations->cancel($order->id, Actor::customer($request->user()->id), $request->validated('reason'));
        } catch (InvalidOrderTransition $e) {
            return back()->withErrors(['cancel' => $e->getMessage()]);
        }

        return to_route('orders.show', $order)->with('success', 'Order dibatalkan.');
    }

    public function confirmation(Request $request, Order $order): Response
    {
        $this->ensureCanView($request, $order);

        return Inertia::render('storefront/order/confirmation', [
            'order' => $this->detail($order),
            'invoice_url' => $this->invoiceUrl($request, $order),
            'payment_url' => $this->paymentUrl($request, $order),
        ]);
    }

    public function invoice(Request $request, Order $order): Response
    {
        $this->ensureCanView($request, $order);

        return Inertia::render('storefront/order/invoice', [
            'order' => $this->detail($order),
        ]);
    }

    private function ensureCanView(Request $request, Order $order): void
    {
        abort_unless($order->isOwnedBy($request->user()?->id) || $request->hasValidSignature(), 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(Order $order): array
    {
        return (new OrderResource($order->load(['items', 'statusHistories'])))->resolve();
    }

    private function paymentUrl(Request $request, Order $order): ?string
    {
        if ($order->payment_method !== PaymentMethod::Online
            || $order->status !== OrderStatus::PendingPayment
            || ($order->expires_at !== null && ! $order->expires_at->isFuture())) {
            return null;
        }

        if ($order->isOwnedBy($request->user()?->id)) {
            return route('orders.payment.show', $order);
        }

        return $order->customer_id === null
            ? url()->temporarySignedRoute('orders.payment.show', $order->expires_at ?? now()->addHour(), ['order' => $order->order_number])
            : null;
    }

    private function invoiceUrl(Request $request, Order $order): string
    {
        if ($order->isOwnedBy($request->user()?->id)) {
            return route('orders.invoice', $order);
        }

        return url()->signedRoute('orders.invoice', ['order' => $order->order_number], now()->addDays(30));
    }
}
