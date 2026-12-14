<?php

namespace App\Modules\Inventory\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Inventory\Http\Resources\StockBalanceResource;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StockBalanceController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim($request->string('q')->toString());

        $balances = StockBalance::query()
            ->with('variant.product')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereHas('variant', fn ($variant) => $variant->where('sku', 'like', "%{$search}%"))
                        ->orWhereHas('variant.product', fn ($product) => $product->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('id')
            ->get();

        return Inertia::render('admin/inventory/index', [
            'balances' => StockBalanceResource::collection($balances)->resolve(),
            'filters' => ['q' => $search],
            // Semua SKU (termasuk yang belum punya saldo) untuk form penerimaan barang (FR-023).
            'receiptOptions' => ProductVariant::query()
                ->with('product:id,name')
                ->orderBy('sku')
                ->get(['id', 'product_id', 'sku'])
                ->map(fn (ProductVariant $variant): array => [
                    'id' => $variant->id,
                    'label' => $variant->sku.' · '.($variant->product->name ?? '-'),
                ])->values()->all(),
        ]);
    }
}
