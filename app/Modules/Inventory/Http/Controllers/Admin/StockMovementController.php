<?php

namespace App\Modules\Inventory\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Domain\StockMovement;
use App\Modules\Inventory\Domain\StockMovementType;
use App\Modules\Inventory\Http\Resources\StockMovementResource;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StockMovementController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim($request->string('q')->toString());
        $type = $request->string('type')->toString();
        $dates = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $from = $dates['from'] ?? null;
        $to = $dates['to'] ?? null;
        $start = $from === null ? null : CarbonImmutable::parse($from, 'Asia/Jakarta')->startOfDay()->utc();
        $end = $to === null ? null : CarbonImmutable::parse($to, 'Asia/Jakarta')->startOfDay()->addDay()->utc();

        $movements = StockMovement::query()
            ->with(['variant.product', 'actor'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereHas('variant', fn ($variant) => $variant->where('sku', 'like', "%{$search}%"))
                        ->orWhereHas('variant.product', fn ($product) => $product->where('name', 'like', "%{$search}%"));
                });
            })
            ->when(StockMovementType::tryFrom($type) !== null, fn ($query) => $query->where('type', $type))
            ->when($start !== null, fn ($query) => $query->where('created_at', '>=', $start))
            ->when($end !== null, fn ($query) => $query->where('created_at', '<', $end))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (StockMovement $movement): array => (new StockMovementResource($movement))->resolve());

        return Inertia::render('admin/inventory/movements', [
            'movements' => $movements,
            'filters' => [
                'q' => $search,
                'type' => $type,
                'from' => $from,
                'to' => $to,
            ],
            'types' => array_map(
                fn (StockMovementType $item): array => ['value' => $item->value, 'label' => $item->label()],
                StockMovementType::cases(),
            ),
        ]);
    }
}
