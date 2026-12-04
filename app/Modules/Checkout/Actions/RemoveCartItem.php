<?php

namespace App\Modules\Checkout\Actions;

use App\Modules\Checkout\Domain\CartItem;
use Illuminate\Support\Facades\DB;

/**
 * Menghapus satu baris cart (AC-3.3).
 */
final class RemoveCartItem
{
    public function handle(CartItem $item): void
    {
        DB::transaction(function () use ($item): void {
            /** @var CartItem $locked */
            $locked = CartItem::query()->lockForUpdate()->findOrFail($item->getKey());
            $locked->delete();
        });
    }
}
