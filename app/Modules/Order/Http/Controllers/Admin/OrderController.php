<?php

namespace App\Modules\Order\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Infrastructure\IdentityGates;
use App\Modules\Order\Actions\HoldOrder;
use App\Modules\Order\Contracts\OrderCancellations;
use App\Modules\Order\Domain\Exceptions\InvalidOrderTransition;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\OrderTransition;
use App\Modules\Order\Http\Requests\AdminOrderIndexRequest;
use App\Modules\Order\Http\Requests\CancelOrderRequest;
use App\Modules\Order\Http\Resources\OrderResource;
use App\Modules\Order\Http\Resources\OrderSummaryResource;
use App\Modules\Order\Http\Support\OrderActors;
use App\Modules\Pricing\Contracts\ProfitSnapshots;
use App\Modules\Pricing\Domain\ContributionProfit;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Daftar dan detail seluruh order untuk admin, dengan filter status dan waktu (FR-017).
 */
class OrderController extends Controller
{
    public function index(AdminOrderIndexRequest $request): Response
    {
        $filters = $request->validated();

        $orders = Order::query()
            ->withCount('items')
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn ($query, string $from) => $query->where(
                'placed_at', '>=', CarbonImmutable::parse($from, 'Asia/Jakarta')->startOfDay()->utc(),
            ))
            ->when($filters['to'] ?? null, fn ($query, string $to) => $query->where(
                'placed_at', '<=', CarbonImmutable::parse($to, 'Asia/Jakarta')->endOfDay()->utc(),
            ))
            ->when($filters['q'] ?? null, fn ($query, string $q) => $query->where(
                fn ($inner) => $inner->where('order_number', 'like', '%'.$q.'%')
                    ->orWhere('customer_name', 'like', '%'.$q.'%'),
            ))
            ->latest('placed_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('admin/order/index', [
            'orders' => OrderSummaryResource::collection($orders->getCollection())->resolve(),
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'total' => $orders->total(),
            ],
            'filters' => [
                'status' => $filters['status'] ?? null,
                'from' => $filters['from'] ?? null,
                'to' => $filters['to'] ?? null,
                'q' => $filters['q'] ?? null,
            ],
            'statuses' => collect(OrderStatus::cases())
                ->map(fn (OrderStatus $status) => ['value' => $status->value, 'label' => $status->label()])
                ->all(),
        ]);
    }

    public function show(Request $request, Order $order, ProfitSnapshots $profits): Response
    {
        return Inertia::render('admin/order/show', [
            'order' => (new OrderResource($order->load(['items', 'statusHistories'])))->resolve(),
            'cancellation' => OrderActors::staffCancellation($request->user(), $order),
            'hold' => [
                'can_hold' => in_array($order->status, OrderTransition::Hold->allowedFrom(), true),
                'can_release' => $order->status === OrderStatus::OnHold,
            ],
            'profit' => $this->profit($request, $order, $profits),
        ]);
    }

    /**
     * Snapshot profit hanya untuk owner (HPP dan profit adalah data owner, FSD 2.4).
     *
     * @return array<string, int|bool|null>|null
     */
    private function profit(Request $request, Order $order, ProfitSnapshots $profits): ?array
    {
        if (Gate::forUser($request->user())->denies(IdentityGates::OWNER_ONLY)) {
            return null;
        }

        $snapshot = $profits->find($order->id);

        if ($snapshot === null) {
            return null;
        }

        return [
            'item_revenue' => $snapshot->item_revenue,
            'refunded_item_amount' => $snapshot->refunded_item_amount,
            'hpp_total' => $snapshot->hpp_total - $snapshot->reversed_hpp,
            'payment_fee' => $snapshot->payment_fee,
            'shipping_charged' => $snapshot->shipping_charged,
            'shipping_actual' => $snapshot->shipping_actual,
            'store_shipping_cost' => ContributionProfit::storeShippingCost($snapshot->shipping_charged, $snapshot->shipping_actual),
            'other_costs' => $snapshot->other_costs,
            'contribution_profit' => $snapshot->contribution_profit,
            'hpp_complete' => $snapshot->hpp_complete,
            'is_complete' => $snapshot->is_complete,
        ];
    }

    /**
     * Admin/owner membatalkan sesuai matriks; setelah shipped hanya owner lewat pengecualian (BRULE-08).
     */
    public function cancel(CancelOrderRequest $request, Order $order, OrderCancellations $cancellations): RedirectResponse
    {
        try {
            $cancellations->cancel(
                $order->id,
                OrderActors::staff($request->user()),
                $request->validated('reason'),
                $request->boolean('owner_exception'),
            );
        } catch (InvalidOrderTransition $e) {
            return back()->withErrors(['cancel' => $e->getMessage()]);
        }

        return to_route('admin.orders.show', $order)->with('success', 'Order dibatalkan.');
    }

    public function hold(Request $request, Order $order, HoldOrder $holds): RedirectResponse
    {
        return $this->changeHold($request, $order, fn (string $reason) => $holds->hold($order->id, OrderActors::staff($request->user()), $reason), 'Order ditahan.');
    }

    public function release(Request $request, Order $order, HoldOrder $holds): RedirectResponse
    {
        return $this->changeHold($request, $order, fn (string $reason) => $holds->release($order->id, OrderActors::staff($request->user()), $reason), 'Penahanan order dilepas.');
    }

    /**
     * @param  callable(string): Order  $apply
     */
    private function changeHold(Request $request, Order $order, callable $apply, string $message): RedirectResponse
    {
        /** @var array{reason: string} $data */
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], [
            'reason.required' => 'Alasan wajib diisi.',
        ]);

        try {
            $apply($data['reason']);
        } catch (InvalidOrderTransition $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        return to_route('admin.orders.show', $order)->with('success', $message);
    }
}
