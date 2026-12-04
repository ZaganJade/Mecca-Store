<?php

namespace App\Modules\Catalog\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Catalog\Domain\ProductMedia;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Customer\Contracts\AgentDirectory;
use App\Modules\Inventory\Contracts\StockAvailability;
use App\Modules\Pricing\Contracts\AgentPriceQuote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Detail produk publik dengan pemilih varian (UC-003, FR-008).
 *
 * Harga, berat, dan ketersediaan setiap varian dikirim dari server; React hanya
 * memilih baris yang cocok dan memformat angka (AD-10).
 */
class ProductPageController extends Controller
{
    public function show(
        Request $request,
        Product $product,
        StockAvailability $stock,
        AgentPriceQuote $agentPrices,
        AgentDirectory $agents,
        Settings $settings,
    ): Response {
        abort_unless($product->status === CatalogStatus::Active, 404);

        $product->load(['category', 'media', 'variants' => fn ($query) => $query->active()->orderBy('id')]);

        $variantIds = array_values($product->variants->map(fn (ProductVariant $variant): int => $variant->id)->all());

        $available = $stock->availableMany($variantIds);
        $agent = $agentPrices->forViewer($variantIds, $request->user());

        // Agen level dengan visibilitas "status" hanya melihat tersedia/menipis/habis (PRD §12A).
        $activeAgent = $agents->activeAgent($request->user()?->id);
        $showQuantity = $activeAgent === null || $activeAgent->stockVisibility === 'quantity';
        $lowThreshold = (int) $settings->get('inventory.low_stock_threshold', 3);

        $variants = $product->variants->map(function (ProductVariant $variant) use ($available, $agent, $showQuantity, $lowThreshold): array {
            $qty = $available[$variant->id];
            $row = [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'size' => $variant->size,
                'color' => $variant->color,
                'weight_gram' => $variant->weight_gram,
                'price' => $variant->price_retail,
                'available' => $showQuantity ? $qty : null,
                'stock_status' => $qty <= 0 ? 'sold_out' : ($qty <= $lowThreshold ? 'low' : 'in_stock'),
                'sold_out' => $qty <= 0,
            ];

            // Harga agen hanya ikut dikirim bila penampil berhak (AC-2.6).
            if (($agent[$variant->id] ?? null) !== null) {
                $row['agent_price'] = $agent[$variant->id];
            }

            return $row;
        })->values();

        $default = $variants->firstWhere('sold_out', false) ?? $variants->first();

        return Inertia::render('storefront/catalog/product', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'description' => $product->description,
                'category' => $product->category?->name,
                'sold_out' => $variants->every(fn (array $variant) => $variant['sold_out']),
            ],
            'media' => $product->media->map(fn (ProductMedia $media) => [
                'id' => $media->id,
                'url' => Storage::disk('public')->url($media->path),
                'alt' => $media->alt_text ?? $product->name,
            ])->values(),
            'variants' => $variants,
            'default_variant_id' => $default['id'] ?? null,
        ]);
    }
}
