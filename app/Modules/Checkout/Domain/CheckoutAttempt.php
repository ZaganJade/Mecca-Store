<?php

namespace App\Modules\Checkout\Domain;

use Database\Factories\CheckoutAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $cart_id
 * @property string $token
 * @property string $review_hash
 * @property int|null $order_id
 */
#[Fillable(['cart_id', 'token', 'review_hash', 'order_id'])]
class CheckoutAttempt extends Model
{
    /** @use HasFactory<CheckoutAttemptFactory> */
    use HasFactory;

    protected static function newFactory(): CheckoutAttemptFactory
    {
        return CheckoutAttemptFactory::new();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['order_id' => 'integer', 'cart_id' => 'integer'];
    }
}
