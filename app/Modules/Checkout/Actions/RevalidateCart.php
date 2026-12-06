<?php

namespace App\Modules\Checkout\Actions;

use App\Modules\Catalog\Contracts\SkuCatalog;
use App\Modules\Checkout\Domain\Cart;
use App\Modules\Checkout\Domain\CartAdjustment;
use App\Modules\Checkout\Domain\CartItem;
use App\Modules\Inventory\Contracts\StockAvailability;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Revalidasi cart saat dibuka kembali (AC-3.4, AC-3.5).
 *
 * Qty yang melebihi stok positif diturunkan ke stok tersedia dan
 * penyesuaiannya dikembalikan untuk dijelaskan ke pengguna. SKU yang
 * nonaktif/terhapus atau stoknya habis tidak dihapus otomatis; baris tetap
 * ditandai agar pengguna memutuskan sendiri. Tidak ada reservasi stok.
 */
final class RevalidateCart
{
    public function __construct(
        private readonly SkuCatalog $skus,
        private readonly StockAvailability $stock,
    ) {}

    /**
     * @return list<CartAdjustment>
     */
    public function handle(Cart $cart): array
    {
        return DB::transaction(function () use ($cart): array {
            /** @var Collection<int, CartItem> $items */
            $items = $cart->items()->lockForUpdate()->get();

            $variantIds = [];

            foreach ($items as $item) {
                $variantIds[] = $item->product_variant_id;
            }

            if ($variantIds === []) {
                return [];
            }

            $skus = $this->skus->findMany($variantIds);
            $availability = $this->stock->availableMany($variantIds);
            $adjustments = [];

            /** @var CartItem $item */
            foreach ($items as $item) {
                $sku = $skus[$item->product_variant_id] ?? null;
                $available = max(0, $availability[$item->product_variant_id] ?? 0);

                if ($sku === null || $available < 1 || $item->qty <= $available) {
                    continue;
                }

                $previousQty = $item->qty;
                $item->qty = $available;
                $item->save();

                $adjustments[] = new CartAdjustment(
                    lineId: $item->id,
                    name: $sku->productName,
                    previousQty: $previousQty,
                    newQty: $available,
                );
            }

            return $adjustments;
        });
    }
}
