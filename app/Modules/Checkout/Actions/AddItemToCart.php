<?php

namespace App\Modules\Checkout\Actions;

use App\Modules\Catalog\Contracts\SkuCatalog;
use App\Modules\Checkout\Domain\Cart;
use App\Modules\Checkout\Domain\CartItem;
use App\Modules\Checkout\Domain\CartMutationResult;
use App\Modules\Checkout\Domain\Exceptions\InsufficientStock;
use App\Modules\Checkout\Domain\Exceptions\SkuNotPurchasable;
use App\Modules\Inventory\Contracts\StockAvailability;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Menambah SKU aktif ke cart; SKU yang sama digabung menjadi satu baris
 * (AC-3.1, AC-3.2). Qty dibatasi stok tersedia tanpa melakukan reservasi
 * (AC-3.4, AC-3.7).
 */
final class AddItemToCart
{
    public function __construct(
        private readonly SkuCatalog $skus,
        private readonly StockAvailability $stock,
    ) {}

    public function handle(Cart $cart, int $variantId, int $qty): CartMutationResult
    {
        $this->assertQty($qty);

        $sku = $this->skus->find($variantId);

        if ($sku === null) {
            throw SkuNotPurchasable::forVariant($variantId);
        }

        return DB::transaction(function () use ($cart, $variantId, $qty, $sku): CartMutationResult {
            /** @var Cart $lockedCart */
            $lockedCart = Cart::query()->lockForUpdate()->findOrFail($cart->getKey());

            /** @var CartItem|null $existing */
            $existing = $lockedCart->items()
                ->where('product_variant_id', $variantId)
                ->lockForUpdate()
                ->first();

            $available = $this->stock->available($variantId);

            if ($available < 1) {
                throw InsufficientStock::forVariant($variantId, $available);
            }

            $requestedQty = $existing instanceof CartItem
                ? $existing->qty + $qty
                : $qty;
            $appliedQty = min(CartItem::MAX_QTY, $requestedQty, $available);

            if ($existing !== null) {
                $existing->qty = $appliedQty;
                $existing->save();

                $item = $existing;
            } else {
                /** @var CartItem $item */
                $item = $lockedCart->items()->create([
                    'product_variant_id' => $variantId,
                    'sku' => $sku->sku,
                    'product_name' => $sku->productName,
                    'variant_label' => $sku->variantLabel(),
                    'qty' => $appliedQty,
                    'unit_price' => $sku->price,
                ]);
            }

            return new CartMutationResult(
                item: $item,
                requestedQty: $requestedQty,
                appliedQty: $appliedQty,
                availableQty: $available,
                adjusted: $appliedQty < $requestedQty,
                limitedByStock: $requestedQty > $available,
            );
        });
    }

    private function assertQty(int $qty): void
    {
        if ($qty < 1 || $qty > CartItem::MAX_QTY) {
            throw new InvalidArgumentException('Jumlah item cart tidak valid.');
        }
    }
}
