<?php

namespace App\Modules\Checkout\Domain;

use Database\Factories\CartItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris cart untuk satu varian (SKU). Varian yang sama selalu digabung
 * lewat unique(cart_id, product_variant_id) (FR-009).
 *
 * `unit_price` adalah snapshot harga saat item pertama ditambahkan. Harga
 * aktual dan perubahan status divalidasi ulang saat cart dibuka (Story 3.2).
 *
 * @property int $id
 * @property int $cart_id
 * @property int $product_variant_id
 * @property string|null $sku
 * @property string|null $product_name
 * @property string|null $variant_label
 * @property int $qty
 * @property int $unit_price
 */
#[Fillable([
    'cart_id', 'product_variant_id', 'sku', 'product_name', 'variant_label', 'qty', 'unit_price',
])]
class CartItem extends Model
{
    /** @use HasFactory<CartItemFactory> */
    use HasFactory;

    /**
     * Batas teknis agar subtotal tetap aman di BIGINT; batas bisnis stok
     * diterapkan pada Story 3.2 lewat kontrak StockAvailability.
     */
    public const MAX_QTY = 1_000_000;

    protected static function newFactory(): CartItemFactory
    {
        return CartItemFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'unit_price' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Cart, $this>
     */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }
}
