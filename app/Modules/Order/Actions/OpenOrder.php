<?php

namespace App\Modules\Order\Actions;

use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Events\OrderPlaced;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderNumber;
use App\Modules\Order\Domain\OrderStatusHistory;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Promotion\Contracts\OrderAttribution;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Membuat order baru lewat T-O01 (online) atau T-O02 (COD).
 *
 * Dipanggil di dalam transaksi checkout (Story 5.4) setelah validasi FR-010.
 * Harga, diskon, dan ongkir di sini sudah berupa snapshot dari server (BRULE-02).
 */
final class OpenOrder
{
    private const MAX_NUMBER_ATTEMPTS = 5;

    public function __construct(private readonly OrderAttribution $attribution) {}

    /**
     * @param  array{
     *     customer_id?: int|null,
     *     customer_name: string,
     *     customer_email: string,
     *     customer_phone?: string|null,
     *     shipping_address?: array<string, mixed>|null,
     *     payment_method: PaymentMethod,
     *     subtotal: int,
     *     discount_total?: int,
     *     shipping_fee?: int,
     *     total: int,
     *     expires_at?: \DateTimeInterface|null,
     *     voucher_codes?: list<string>, // applied codes from server-side promotion evaluation
     *     agent_snapshot?: array<string, mixed>,
     *     shipping_snapshot?: array<string, mixed>,
     * }  $data
     * @param  list<array{
     *     product_variant_id?: int|null,
     *     sku: string,
     *     product_name: string,
     *     variant_label?: string|null,
     *     quantity: int,
     *     unit_price: int,
     *     discount_amount?: int,
     *     line_total: int,
     *     unit_hpp?: int|null,
     * }>  $items
     */
    public function handle(array $data, array $items): Order
    {
        $transition = $data['payment_method']->placementTransition();

        return DB::transaction(function () use ($data, $items, $transition): Order {
            $placedAt = now();
            $attribution = $this->attribution->current();
            $voucherCodes = array_values(array_unique($data['voucher_codes'] ?? []));
            $order = $this->createWithUniqueNumber([
                'customer_id' => $data['customer_id'] ?? null,
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'] ?? null,
                'shipping_address' => $data['shipping_address'] ?? null,
                'payment_method' => $data['payment_method'],
                'status' => $transition->to(),
                'subtotal' => $data['subtotal'],
                'discount_total' => $data['discount_total'] ?? 0,
                'shipping_fee' => $data['shipping_fee'] ?? 0,
                'total' => $data['total'],
                'expires_at' => $data['expires_at'] ?? null,
                'placed_at' => $placedAt,
                ...$attribution->toArray(),
                'voucher_codes' => $voucherCodes,
                'agent_snapshot' => $data['agent_snapshot'] ?? null,
                'shipping_snapshot' => $data['shipping_snapshot'] ?? null,
            ]);

            $order->items()->createMany($items);
            $this->attribution->record($order->id, $attribution, $voucherCodes);

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'transition' => $transition,
                'from_status' => null,
                'to_status' => $order->status,
                'actor_type' => Actor::system()->type,
                'actor_id' => null,
                'reason' => null,
                'created_at' => $placedAt,
            ]);

            event(new OrderPlaced((string) Str::ulid(), $order->id, $order->order_number, $placedAt));

            return $order->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createWithUniqueNumber(array $attributes): Order
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                $orderNumber = OrderNumber::generate($attributes['placed_at']);

                return DB::transaction(fn (): Order => Order::query()->create([
                    ...$attributes,
                    'order_number' => $orderNumber,
                    'invoice_number' => OrderNumber::invoiceFor($orderNumber),
                ]));
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= self::MAX_NUMBER_ATTEMPTS) {
                    throw $e;
                }
            }
        }
    }
}
