<?php

namespace App\Modules\Order\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Http\Resources\OrderResource;
use App\Modules\Order\Http\Resources\OrderSummaryResource;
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
        ]);
    }

    public function confirmation(Request $request, Order $order): Response
    {
        $this->ensureCanView($request, $order);

        return Inertia::render('storefront/order/confirmation', [
            'order' => $this->detail($order),
            'invoice_url' => $this->invoiceUrl($request, $order),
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

    private function invoiceUrl(Request $request, Order $order): string
    {
        if ($order->isOwnedBy($request->user()?->id)) {
            return route('orders.invoice', $order);
        }

        return url()->signedRoute('orders.invoice', $order, now()->addDays(30));
    }
}
