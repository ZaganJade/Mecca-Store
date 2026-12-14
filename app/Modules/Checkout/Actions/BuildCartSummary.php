<?php

namespace App\Modules\Checkout\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Catalog\Contracts\SkuCatalog;
use App\Modules\Checkout\Domain\Cart;
use App\Modules\Checkout\Domain\CartAdjustment;
use App\Modules\Checkout\Domain\CartItem;
use App\Modules\Checkout\Domain\CartLine;
use App\Modules\Checkout\Domain\CartSummary;
use App\Modules\Customer\Contracts\AgentDirectory;
use App\Modules\Customer\Contracts\AgentOrderRules;
use App\Modules\Inventory\Contracts\StockAvailability;
use App\Modules\Pricing\Contracts\AgentPriceQuote;
use App\Modules\Promotion\Contracts\VoucherAvailability;

/**
 * Menyusun tampilan cart dari snapshot baris + data SKU/stok terbaru.
 *
 * Harga dan status diambil ulang saat cart dibuka (AC-3.5), tetapi snapshot
 * `unit_price` tidak diubah karena snapshot baru terbentuk saat checkout
 * (BRULE-02). Subtotal memakai harga yang berlaku saat ini dan dihitung server
 * (AD-10): harga agen dari Pricing untuk agen active (BRULE-11), retail untuk
 * lainnya. Minimum order agen ditampilkan di konteks cart (BRULE-12) dan voucher
 * retail tidak ditawarkan pada harga agen (PRD §12A). Indikasi promo dari
 * Promotion (AC-3.8).
 */
final class BuildCartSummary
{
    public function __construct(
        private readonly SkuCatalog $skus,
        private readonly StockAvailability $stock,
        private readonly VoucherAvailability $vouchers,
        private readonly AgentPriceQuote $agentPrices,
        private readonly AgentDirectory $agents,
        private readonly AgentOrderRules $agentRules,
        private readonly Settings $settings,
    ) {}

    /**
     * @param  list<CartAdjustment>  $adjustments
     */
    public function handle(Cart $cart, array $adjustments = [], ?User $viewer = null): CartSummary
    {
        $items = $cart->items()->get();

        $variantIds = [];

        foreach ($items as $item) {
            $variantIds[] = $item->product_variant_id;
        }

        $skus = $this->skus->findMany($variantIds);
        $availability = $this->stock->availableMany($variantIds);
        $agentPrices = $this->agentPrices->forViewer($variantIds, $viewer);
        $activeAgent = $this->agents->activeAgent($viewer?->id);
        $showQuantity = $activeAgent === null || $activeAgent->stockVisibility === 'quantity';
        $lowThreshold = (int) $this->settings->get('inventory.low_stock_threshold', 3);

        $lines = [];
        $itemCount = 0;
        $subtotal = 0;
        $hasUnavailable = false;
        $hasStockIssues = false;
        $hasPriceChanges = false;

        /** @var CartItem $item */
        foreach ($items as $item) {
            $sku = $skus[$item->product_variant_id] ?? null;
            $availableQty = max(0, $availability[$item->product_variant_id] ?? 0);

            $retailUnitPrice = $sku->price ?? $item->unit_price;
            $agentUnitPrice = $sku !== null ? ($agentPrices[$item->product_variant_id] ?? null) : null;
            $currentUnitPrice = $agentUnitPrice ?? $retailUnitPrice;
            $lineSubtotal = $currentUnitPrice * $item->qty;
            $priceChanged = $sku !== null && $sku->price !== $item->unit_price;
            $inStock = $sku !== null && $availableQty > 0;
            $overStock = $item->qty > $availableQty;

            if ($sku === null) {
                $hasUnavailable = true;
            }

            if ($sku !== null && (! $inStock || $overStock)) {
                $hasStockIssues = true;
            }

            if ($priceChanged) {
                $hasPriceChanges = true;
            }

            $lines[] = new CartLine(
                id: $item->id,
                variantId: $item->product_variant_id,
                sku: $sku->sku ?? $item->sku ?? '-',
                name: $sku->productName ?? $item->product_name ?? 'Produk tidak tersedia',
                variantLabel: $sku?->variantLabel() ?? $item->variant_label,
                unitPrice: $item->unit_price,
                currentUnitPrice: $currentUnitPrice,
                qty: $item->qty,
                subtotal: $lineSubtotal,
                available: $sku !== null,
                inStock: $inStock,
                stockAvailable: $showQuantity ? $availableQty : null,
                overStock: $overStock,
                priceChanged: $priceChanged,
                stockStatus: $availableQty <= 0 ? 'sold_out' : ($availableQty <= $lowThreshold ? 'low' : 'in_stock'),
                retailUnitPrice: $retailUnitPrice,
                agentPrice: $agentUnitPrice !== null,
            );

            $itemCount += $item->qty;
            $subtotal += $lineSubtotal;
        }

        $agentCheck = $this->agentRules->check($viewer?->id, array_map(
            fn (CartLine $line): array => ['sku_id' => $line->variantId, 'quantity' => $line->qty],
            $lines,
        ));

        $promotion = ! $agentCheck->retailVouchersAllowed ? null : $this->vouchers->forCart(
            array_map(
                fn (CartLine $line): array => [
                    'variant_id' => $line->variantId,
                    'line_total' => $line->subtotal,
                ],
                $lines,
            ),
            $subtotal,
            $viewer?->id,
            $viewer?->email,
        );

        return new CartSummary(
            lines: $lines,
            itemCount: $itemCount,
            subtotal: $subtotal,
            hasUnavailableItems: $hasUnavailable,
            hasStockIssues: $hasStockIssues,
            hasPriceChanges: $hasPriceChanges,
            adjustments: $adjustments,
            promotion: $promotion,
            agent: $agentCheck->applies ? [
                'level_label' => $agentCheck->levelLabel ?? (string) $agentCheck->level,
                'min_order_qty' => (int) $agentCheck->minOrderQty,
                'total_qty' => $agentCheck->totalQty,
                'violations' => $agentCheck->violations,
            ] : null,
        );
    }
}
