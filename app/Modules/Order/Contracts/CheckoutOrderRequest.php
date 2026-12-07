<?php

namespace App\Modules\Order\Contracts;

final readonly class CheckoutOrderRequest
{
    /**
     * @param array{
     *   customer_id: int|null, customer_name: string, customer_email: string, customer_phone: string,
     *   shipping_address: array<string, mixed>, payment_method: string, subtotal: int,
     *   discount_total: int, shipping_fee: int, total: int, agent_snapshot: array<string, mixed>,
     *   shipping_snapshot: array<string, mixed>, voucher_codes: list<string>, actor_role: string
     * } $data Snapshot tervalidasi server, bukan input harga dari browser.
     * @param list<array{
     *   product_variant_id: int, sku: string, product_name: string, variant_label: string|null,
     *   quantity: int, unit_price: int, discount_amount: int, unit_hpp: int|null, line_total: int
     * }> $items
     * @param  array<int, int>  $reservations
     */
    public function __construct(public array $data, public array $items, public array $reservations) {}
}
