<?php

namespace App\Modules\Inventory\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Inventory\Domain\StockBalance;
use BackedEnum;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Daftar stok menipis dan ambang per SKU (FR-025, AC-9.5). */
final class LowStockController extends Controller
{
    public function index(Request $request, Settings $settings): Response
    {
        $default = (int) $settings->get('inventory.low_stock_threshold');
        $all = $request->boolean('all');

        $balances = StockBalance::query()
            ->with('variant.product')
            ->when(! $all, fn ($query) => $query->lowStock($default))
            ->orderBy('id')
            ->get()
            ->map(fn (StockBalance $balance): array => [
                'id' => $balance->id,
                'sku' => $balance->variant?->sku,
                'product_name' => $balance->variant?->product?->name,
                'available' => $balance->available(),
                'custom_threshold' => $balance->low_stock_threshold,
                'threshold' => $balance->lowStockThreshold($default),
                'is_low' => $balance->available() <= $balance->lowStockThreshold($default),
            ])
            ->sortBy('available')
            ->values();

        return Inertia::render('admin/inventory/low-stock', [
            'balances' => $balances,
            'defaultThreshold' => $default,
            'filters' => ['all' => $all],
        ]);
    }

    public function updateThreshold(Request $request, StockBalance $stockBalance, AuditLog $auditLog): RedirectResponse
    {
        /** @var array{low_stock_threshold: int|string|null} $validated */
        $validated = $request->validate([
            'low_stock_threshold' => ['present', 'nullable', 'integer', 'min:0', 'max:100000'],
        ]);
        $threshold = $validated['low_stock_threshold'] === null ? null : (int) $validated['low_stock_threshold'];
        $before = $stockBalance->low_stock_threshold;

        $stockBalance->forceFill(['low_stock_threshold' => $threshold])->save();

        $role = $request->user()?->getAttribute('role');
        $auditLog->record(
            actorId: $request->user()?->id,
            actorRole: $role instanceof BackedEnum ? (string) $role->value : null,
            action: 'inventory.low_stock_threshold_changed',
            objectType: 'stock_balance',
            objectId: (string) $stockBalance->id,
            before: ['low_stock_threshold' => $before],
            after: ['low_stock_threshold' => $threshold],
            ipAddress: $request->ip(),
        );

        return back()->with('success', 'Ambang stok menipis diperbarui.');
    }
}
