<?php

namespace App\Modules\Checkout\Domain;

use App\Models\User;
use Database\Factories\CartFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cart tamu (guest_token) atau cart akun (user_id).
 *
 * DAT-17 dimiliki modul Cart & Checkout (ARC-M06). Cart tidak menyimpan
 * status transaksi; ia hanya wadah sementara menuju checkout.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string|null $guest_token
 */
#[Fillable(['user_id', 'guest_token'])]
class Cart extends Model
{
    /** @use HasFactory<CartFactory> */
    use HasFactory;

    protected static function newFactory(): CartFactory
    {
        return CartFactory::new();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<CartItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class)->orderBy('id');
    }
}
