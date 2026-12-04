<?php

namespace App\Modules\Checkout\Actions;

use App\Modules\Checkout\Domain\CartItem;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Mengubah jumlah item cart (AC-3.3). Subtotal tidak disimpan di baris;
 * nilainya dihitung ulang dari snapshot harga saat cart dibaca.
 */
final class UpdateCartItemQuantity
{
    public function handle(CartItem $item, int $qty): CartItem
    {
        if ($qty < 1 || $qty > CartItem::MAX_QTY) {
            throw new InvalidArgumentException('Jumlah item cart tidak valid.');
        }

        return DB::transaction(function () use ($item, $qty): CartItem {
            /** @var CartItem $locked */
            $locked = CartItem::query()->lockForUpdate()->findOrFail($item->getKey());
            $locked->qty = $qty;
            $locked->save();

            return $locked;
        });
    }
}
