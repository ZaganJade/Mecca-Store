<?php

namespace App\Modules\Checkout\Actions;

use App\Modules\Catalog\Contracts\SkuCatalog;
use App\Modules\Checkout\Domain\Cart;
use App\Modules\Checkout\Domain\CartItem;
use App\Modules\Checkout\Domain\CartLine;
use App\Modules\Checkout\Domain\CartSummary;

/**
 * Menyusun tampilan cart dari snapshot baris + data SKU aktif.
 *
 * Subtotal dihitung server dari `unit_price` snapshot. SKU yang sudah tidak
 * tersedia tetap ditampilkan sebagai baris tidak tersedia; penanganan
 * perubahan harga/stok menyusul di Story 3.2.
 */
final class BuildCartSummary
{
    public function __construct(private readonly SkuCatalog $skus) {}

    public function handle(Cart $cart): CartSummary
    {
        $items = $cart->items()->get();

        $variantIds = [];

        foreach ($items as $item) {
            $variantIds[] = $item->product_variant_id;
        }

        $skus = $this->skus->findMany($variantIds);

        $lines = [];
        $itemCount = 0;
        $subtotal = 0;
        $hasUnavailable = false;

        /** @var CartItem $item */
        foreach ($items as $item) {
            $sku = $skus[$item->product_variant_id] ?? null;
            $lineSubtotal = $item->qty * $item->unit_price;

            if ($sku === null) {
                $hasUnavailable = true;
            }

            $lines[] = new CartLine(
                id: $item->id,
                variantId: $item->product_variant_id,
                sku: $sku->sku ?? '-',
                name: $sku->productName ?? 'Produk tidak tersedia',
                variantLabel: $sku?->variantLabel(),
                unitPrice: $item->unit_price,
                qty: $item->qty,
                subtotal: $lineSubtotal,
                available: $sku !== null,
            );

            $itemCount += $item->qty;
            $subtotal += $lineSubtotal;
        }

        return new CartSummary(
            lines: $lines,
            itemCount: $itemCount,
            subtotal: $subtotal,
            hasUnavailableItems: $hasUnavailable,
        );
    }
}
