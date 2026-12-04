<?php

namespace Database\Factories;

use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderNumber;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(5, 50) * 10_000;
        $shippingFee = 18_000;

        $orderNumber = OrderNumber::generate(now());

        return [
            'order_number' => $orderNumber,
            'invoice_number' => OrderNumber::invoiceFor($orderNumber),
            'customer_id' => null,
            'customer_name' => fake()->name(),
            'customer_email' => fake()->unique()->safeEmail(),
            'customer_phone' => null,
            'shipping_address' => null,
            'payment_method' => PaymentMethod::Online,
            'status' => OrderStatus::PendingPayment,
            'held_from' => null,
            'subtotal' => $subtotal,
            'discount_total' => 0,
            'shipping_fee' => $shippingFee,
            'total' => $subtotal + $shippingFee,
            'expires_at' => now()->addHour(),
            'placed_at' => now(),
        ];
    }

    public function status(OrderStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }

    public function cod(): static
    {
        return $this->state(fn () => [
            'payment_method' => PaymentMethod::Cod,
            'status' => OrderStatus::Confirmed,
            'expires_at' => null,
        ]);
    }
}
