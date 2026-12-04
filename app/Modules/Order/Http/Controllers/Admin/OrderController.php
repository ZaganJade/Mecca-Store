<?php

namespace App\Modules\Order\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Http\Requests\AdminOrderIndexRequest;
use App\Modules\Order\Http\Resources\OrderResource;
use App\Modules\Order\Http\Resources\OrderSummaryResource;
use Carbon\CarbonImmutable;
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

    public function show(Order $order): Response
    {
        return Inertia::render('admin/order/show', [
            'order' => (new OrderResource($order->load(['items', 'statusHistories'])))->resolve(),
        ]);
    }
}
