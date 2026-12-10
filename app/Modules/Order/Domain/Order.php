<?php

namespace App\Modules\Order\Domain;

use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $order_number
 * @property string|null $invoice_number
 * @property OrderKind $kind
 * @property int|null $customer_id
 * @property string $customer_name
 * @property string $customer_email
 * @property string|null $customer_phone
 * @property array<string, mixed>|null $shipping_address
 * @property PaymentMethod $payment_method
 * @property OrderStatus $status
 * @property OrderStatus|null $held_from
 * @property int $subtotal
 * @property int $discount_total
 * @property int $shipping_fee
 * @property int $total
 * @property CarbonImmutable|null $expires_at
 * @property CarbonImmutable $placed_at
 */
#[Fillable([
    'order_number', 'invoice_number', 'kind', 'customer_id', 'customer_name', 'customer_email', 'customer_phone',
    'shipping_address', 'payment_method', 'status', 'held_from', 'subtotal',
    'discount_total', 'shipping_fee', 'total', 'expires_at', 'placed_at',
    'source', 'medium', 'campaign', 'referral', 'voucher_codes',
    'agent_snapshot', 'shipping_snapshot',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    public function isOwnedBy(?int $userId): bool
    {
        return $userId !== null && $this->customer_id === $userId;
    }

    protected static function newFactory(): OrderFactory
    {
        return OrderFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'shipping_address' => 'array',
            'agent_snapshot' => 'array',
            'shipping_snapshot' => 'array',
            'voucher_codes' => 'array',
            'payment_method' => PaymentMethod::class,
            'kind' => OrderKind::class,
            'status' => OrderStatus::class,
            'held_from' => OrderStatus::class,
            'subtotal' => 'integer',
            'discount_total' => 'integer',
            'shipping_fee' => 'integer',
            'total' => 'integer',
            'expires_at' => 'immutable_datetime',
            'placed_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<OrderStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }
}
