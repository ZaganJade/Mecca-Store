<?php

namespace App\Modules\Checkout\Actions;

use App\Models\User;
use App\Modules\Checkout\Domain\Cart;
use App\Modules\Checkout\Domain\CheckoutAttempt;
use App\Modules\Checkout\Domain\CheckoutReview;
use App\Modules\Inventory\Domain\InsufficientStock;
use App\Modules\Order\Contracts\CheckoutOrderRequest;
use App\Modules\Order\Contracts\OrderPlacement;
use App\Modules\Order\Contracts\PlacedOrder;
use App\Modules\Promotion\Contracts\VoucherRedemptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PlaceCheckout
{
    public function __construct(
        private readonly BuildCheckoutPreview $previews,
        private readonly OrderPlacement $orders,
        private readonly VoucherRedemptions $redemptions,
    ) {}

    /**
     * @param  array<string, mixed>|null  $draft
     * @param  array{courier: string, service: string, payment_method: string, voucher_code?: string|null, voucher_codes?: list<string>|null}|null  $selection
     */
    public function handle(Cart $cart, ?User $viewer, string $token, ?array $draft, ?array $selection): PlacedOrder
    {
        // Provider quote di luar transaksi/locking (AD-2/AD-11).
        $attempt = CheckoutAttempt::query()->where('cart_id', $cart->id)->where('token', $token)->firstOrFail();
        if ($attempt->order_id !== null) {
            return $this->orders->findPlaced($attempt->order_id) ?? throw ValidationException::withMessages(['checkout' => 'Referensi pesanan tidak ditemukan. Hubungi toko.']);
        }
        if ($draft === null || $selection === null || ($draft['cart_id'] ?? null) !== $cart->id) {
            throw ValidationException::withMessages(['checkout' => 'Isi ulang alamat dan periksa ringkasan sebelum memesan.']);
        }
        $preview = $this->previews->handle(
            $cart,
            $viewer,
            $draft['address'],
            $selection,
            customerEmail: $draft['customer_email'] ?? null,
        );
        $hash = CheckoutReview::fingerprint($cart->id, $draft, $selection, $preview);
        if (! hash_equals($attempt->review_hash, $hash)) {
            throw ValidationException::withMessages(['checkout' => 'Harga, jumlah, promo, atau ongkir berubah. Periksa ulang ringkasan sebelum mengonfirmasi.']);
        }

        try {
            return DB::transaction(function () use ($cart, $viewer, $token, $draft, $selection, $preview): PlacedOrder {
                Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();
                $attempt = CheckoutAttempt::query()->where('cart_id', $cart->id)->where('token', $token)->lockForUpdate()->firstOrFail();
                if ($attempt->order_id !== null) {
                    return $this->orders->findPlaced($attempt->order_id) ?? throw ValidationException::withMessages(['checkout' => 'Referensi pesanan tidak ditemukan.']);
                }
                $cart->items()->orderBy('product_variant_id')->lockForUpdate()->get();
                // Tidak memanggil provider di sini: validasi ulang Catalog/Pricing/stok
                // memakai quote tarif yang sudah didapat di luar transaksi.
                $locked = $this->previews->handle(
                    $cart,
                    $viewer,
                    $draft['address'],
                    $selection,
                    $preview['rates'],
                    customerEmail: $draft['customer_email'] ?? null,
                );
                if (! hash_equals($attempt->review_hash, CheckoutReview::fingerprint($cart->id, $draft, $selection, $locked))) {
                    throw ValidationException::withMessages(['checkout' => 'Data keranjang berubah. Periksa ulang ringkasan.']);
                }
                $items = [];
                $reservations = [];
                foreach ($locked['lines'] as $line) {
                    $reservations[$line['sku_id']] = $line['quantity'];
                    $items[] = [
                        'product_variant_id' => $line['sku_id'], 'sku' => $line['sku'], 'product_name' => $line['product_name'],
                        'variant_label' => $line['variant_label'], 'quantity' => $line['quantity'],
                        'unit_price' => $line['unit_price'], 'discount_amount' => $line['discount_amount'],
                        'unit_hpp' => $line['unit_hpp'], 'line_total' => $line['line_total'],
                    ];
                }
                $result = $this->orders->place(new CheckoutOrderRequest([
                    'customer_id' => $viewer?->id, 'customer_name' => $draft['customer_name'], 'customer_email' => $draft['customer_email'],
                    'customer_phone' => $draft['address']['phone'], 'shipping_address' => $draft['address'],
                    'payment_method' => $selection['payment_method'], 'subtotal' => $locked['subtotal'],
                    'discount_total' => $locked['discount_total'], 'shipping_fee' => $locked['shipping_fee'], 'total' => $locked['total'],
                    'agent_snapshot' => $locked['agent_snapshot'], 'voucher_codes' => $locked['voucher_codes'],
                    'shipping_snapshot' => [
                        'courier' => $locked['selected_rate']->courier, 'service' => $locked['selected_rate']->service,
                        'quoted_cost' => $locked['selected_rate']->cost, 'weight_gram' => $locked['weight_gram'],
                    ], 'actor_role' => $viewer?->role->value ?? 'guest',
                ], $items, $reservations));
                // Kuota voucher dikurangi di transaksi yang sama dengan order dan
                // stok; kegagalan di sini membatalkan seluruh pesanan (BRULE-29).
                $this->redemptions->reserve(
                    orderId: $result->id,
                    codes: $locked['voucher_codes'],
                    itemDiscountTotal: $locked['discount_total'],
                    shippingDiscount: max(0, $locked['selected_rate']->cost - $locked['shipping_fee']),
                    customerId: $viewer?->id,
                    customerEmail: $draft['customer_email'] ?? null,
                );
                $attempt->forceFill(['order_id' => $result->id])->save();
                $cart->items()->delete();

                return $result;
            }, 3);
        } catch (InsufficientStock $exception) {
            throw ValidationException::withMessages(['items.'.$exception->skuId => $exception->getMessage()]);
        }
    }
}
