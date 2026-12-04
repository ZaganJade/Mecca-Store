<?php

namespace App\Modules\Checkout\Actions;

use App\Modules\Catalog\Contracts\SkuCatalog;
use App\Modules\Checkout\Domain\Cart;
use App\Modules\Checkout\Domain\CartItem;
use App\Modules\Checkout\Domain\Exceptions\SkuNotPurchasable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Menambah SKU aktif ke cart; SKU yang sama digabung menjadi satu baris
 * (AC-3.1, AC-3.2).
 */
final class AddItemToCart
{
    public function __construct(private readonly SkuCatalog $skus) {}

    public function handle(Cart $cart, int $variantId, int $qty): CartItem
    {
        $this->assertQty($qty);

        $sku = $this->skus->find($variantId);

        if ($sku === null) {
            throw SkuNotPurchasable::forVariant($variantId);
        }

        return DB::transaction(function () use ($cart, $variantId, $qty, $sku): CartItem {
            /** @var Cart $lockedCart */
            $lockedCart = Cart::query()->lockForUpdate()->findOrFail($cart->getKey());

            /** @var CartItem|null $existing */
            $existing = $lockedCart->items()
                ->where('product_variant_id', $variantId)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                $existing->qty = min(CartItem::MAX_QTY, $existing->qty + $qty);
                $existing->save();

                return $existing;
            }

            /** @var CartItem $created */
            $created = $lockedCart->items()->create([
                'product_variant_id' => $variantId,
                'qty' => min(CartItem::MAX_QTY, $qty),
                'unit_price' => $sku->price,
            ]);

            return $created;
        });
    }

    private function assertQty(int $qty): void
    {
        if ($qty < 1 || $qty > CartItem::MAX_QTY) {
            throw new InvalidArgumentException('Jumlah item cart tidak valid.');
        }
    }
}
