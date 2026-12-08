<?php

namespace App\Modules\Checkout\Actions;

use App\Modules\Catalog\Contracts\SkuCatalog;
use App\Modules\Checkout\Domain\Cart;
use App\Modules\Checkout\Domain\CartAdjustment;
use App\Modules\Checkout\Domain\CartItem;
use App\Modules\Checkout\Domain\CartLine;
use App\Modules\Checkout\Domain\CartSummary;
use App\Modules\Inventory\Contracts\StockAvailability;
use App\Modules\Promotion\Contracts\VoucherAvailability;

/**
 * Menyusun tampilan cart dari snapshot baris + data SKU/stok terbaru.
 *
 * Harga dan status diambil ulang saat cart dibuka (AC-3.5), tetapi snapshot
 * `unit_price` tidak diubah karena snapshot baru terbentuk saat checkout
 * (BRULE-02). Subtotal memakai harga aktif saat ini dan dihitung server
 * (AD-10). Indikasi promo diisi Promotion bila ada voucher relevan (AC-3.8).
 */
final class BuildCartSummary
{
    public function __construct(
        private readonly SkuCatalog $skus,
        private readonly StockAvailability $stock,
        private readonly VoucherAvailability $vouchers,
    ) {}

    /**
     * @param  list<CartAdjustment>  $adjustments
     */
    public function handle(
        Cart $cart,
        array $adjustments = [],
        ?int $customerId = null,
        ?string $customerEmail = null,
    ): CartSummary {
        $items = $cart->items()->get();

        $variantIds = [];

        foreach ($items as $item) {
            $variantIds[] = $item->product_variant_id;
        }

        $skus = $this->skus->findMany($variantIds);
        $availability = $this->stock->availableMany($variantIds);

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

            $currentUnitPrice = $sku->price ?? $item->unit_price;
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
                stockAvailable: $availableQty,
                overStock: $overStock,
                priceChanged: $priceChanged,
            );

            $itemCount += $item->qty;
            $subtotal += $lineSubtotal;
        }

        $promotion = $this->vouchers->forCart(
            array_map(
                fn (CartLine $line): array => [
                    'variant_id' => $line->variantId,
                    'line_total' => $line->subtotal,
                ],
                $lines,
            ),
            $subtotal,
            $customerId,
            $customerEmail,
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
        );
    }
}
