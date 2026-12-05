<?php

namespace App\Modules\Checkout\Actions;

use App\Modules\Catalog\Contracts\SkuCatalog;
use App\Modules\Checkout\Domain\CartItem;
use App\Modules\Checkout\Domain\CartMutationResult;
use App\Modules\Checkout\Domain\Exceptions\InsufficientStock;
use App\Modules\Checkout\Domain\Exceptions\SkuNotPurchasable;
use App\Modules\Inventory\Contracts\StockAvailability;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Mengubah jumlah item cart (AC-3.3) dengan batas stok tersedia (AC-3.4).
 * Subtotal tidak disimpan di baris; nilainya dihitung ulang saat cart dibaca.
 */
final class UpdateCartItemQuantity
{
    public function __construct(
        private readonly StockAvailability $stock,
        private readonly SkuCatalog $skus,
    ) {}

    public function handle(CartItem $item, int $qty): CartMutationResult
    {
        if ($qty < 1 || $qty > CartItem::MAX_QTY) {
            throw new InvalidArgumentException('Jumlah item cart tidak valid.');
        }

        return DB::transaction(function () use ($item, $qty): CartMutationResult {
            /** @var CartItem $locked */
            $locked = CartItem::query()->lockForUpdate()->findOrFail($item->getKey());

            if ($this->skus->find($locked->product_variant_id) === null) {
                throw SkuNotPurchasable::forVariant($locked->product_variant_id);
            }

            $available = $this->stock->available($locked->product_variant_id);

            if ($available < 1) {
                throw InsufficientStock::forVariant($locked->product_variant_id, $available);
            }

            $appliedQty = min($qty, $available);

            $locked->qty = $appliedQty;
            $locked->save();

            return new CartMutationResult(
                item: $locked,
                requestedQty: $qty,
                appliedQty: $appliedQty,
                availableQty: $available,
                adjusted: $appliedQty < $qty,
                limitedByStock: $qty > $available,
            );
        });
    }
}
