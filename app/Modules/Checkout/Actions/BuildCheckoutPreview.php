<?php

namespace App\Modules\Checkout\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Checkout\Contracts\CodEligibilityCheck;
use App\Modules\Checkout\Domain\Cart;
use App\Modules\Customer\Contracts\AgentOrderRules;
use App\Modules\Inventory\Contracts\StockAvailability;
use App\Modules\Pricing\Contracts\PriceQuote;
use App\Modules\Promotion\Contracts\PromotionEvaluator;
use App\Modules\Shipping\Contracts\ShippingPort;
use App\Modules\Shipping\Contracts\ShippingQuoteRequest;
use App\Modules\Shipping\Contracts\ShippingRate;
use App\Support\ProviderException;
use Illuminate\Validation\ValidationException;

final class BuildCheckoutPreview
{
    public function __construct(
        private readonly PriceQuote $prices,
        private readonly AgentOrderRules $agentRules,
        private readonly StockAvailability $stock,
        private readonly ShippingPort $shipping,
        private readonly Settings $settings,
        private readonly CodEligibilityCheck $cod,
        private readonly PromotionEvaluator $promotions,
    ) {}

    /**
     * @param  array<string, mixed>|null  $address
     * @param  array{courier: string, service: string, payment_method: string, voucher_code?: string|null, voucher_codes?: list<string>|null}|null  $selection
     * @param  list<ShippingRate>|null  $quotedRates  Hanya hasil quote server di luar transaksi.
     * @return array<string, mixed>
     */
    public function handle(Cart $cart, ?User $viewer, ?array $address = null, ?array $selection = null, ?array $quotedRates = null, ?string $customerEmail = null): array
    {
        $lines = array_values($cart->items()->orderBy('product_variant_id')->get()->map(fn ($item): array => [
            'sku_id' => $item->product_variant_id, 'quantity' => $item->qty,
        ])->all());
        if ($lines === []) {
            throw ValidationException::withMessages(['cart' => 'Keranjang kosong. Tambahkan item sebelum checkout.']);
        }
        $rules = $this->agentRules->check($viewer?->id, $lines);
        if (! $rules->passes()) {
            throw ValidationException::withMessages(['agent' => $rules->violations]);
        }
        $quote = $this->prices->forCart($lines, $viewer?->id);
        $availability = $this->stock->availableMany(array_column($lines, 'sku_id'));
        $errors = [];
        foreach ($lines as $line) {
            if (($availability[$line['sku_id']] ?? 0) < $line['quantity']) {
                $errors['items.'.$line['sku_id']] = 'Stok tidak mencukupi. Perbarui jumlah pada keranjang.';
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
        $rates = $quotedRates ?? [];
        if ($address !== null && $quotedRates === null) {
            try {
                $rates = $this->shipping->quote(new ShippingQuoteRequest(
                    (string) $this->settings->get('shipping.origin_area'), $address['area_code'] ?? 'postal-'.$address['postal_code'], $quote->weightGram, $quote->subtotal,
                ));
            } catch (ProviderException $exception) {
                throw ValidationException::withMessages(['shipping' => 'Tarif pengiriman belum tersedia. Silakan coba lagi atau hubungi toko.']);
            }
        }
        $rate = null;
        foreach ($rates as $candidate) {
            if ($selection !== null && $candidate->courier === $selection['courier'] && $candidate->service === $selection['service']) {
                $rate = $candidate;
            }
        }
        if ($selection !== null && $rate === null) {
            throw ValidationException::withMessages(['courier' => 'Pilihan kurir tidak tersedia. Pilih ulang pengiriman.']);
        }
        $shippingFee = $rate === null ? 0 : $rate->cost;
        $promotionCart = [
            'lines' => $quote->lines, 'subtotal' => $quote->subtotal, 'shipping_fee' => $shippingFee,
            'agent_prices' => $quote->agentPrices,
            'voucher_codes' => $selection['voucher_codes'] ?? null,
            'customer_id' => $viewer?->id, 'customer_email' => $customerEmail,
        ];
        $promotion = $this->promotions->apply($promotionCart, $selection['voucher_code'] ?? null);
        $discounted = [];
        $allocatedDiscount = 0;
        foreach ($quote->lines as $line) {
            $discount = $promotion->lineDiscounts[$line['sku_id']] ?? 0;
            if ($discount < 0 || $discount > $line['line_total']) {
                throw ValidationException::withMessages(['voucher_code' => 'Alokasi diskon belum valid. Hapus voucher dan coba lagi.']);
            }
            $allocatedDiscount += $discount;
            $line['discount_amount'] = $discount;
            $line['line_total'] -= $discount;
            $discounted[] = $line;
        }
        if ($promotion->discountTotal !== $allocatedDiscount || $promotion->shippingDiscount < 0
            || $promotion->shippingDiscount > $shippingFee
            || ($quote->agentPrices && $promotion->voucherCodes !== [])) {
            throw ValidationException::withMessages(['voucher_code' => 'Voucher tidak dapat diterapkan pada pesanan ini.']);
        }
        $shippingFee -= $promotion->shippingDiscount;
        $total = $quote->subtotal - $promotion->discountTotal + $shippingFee;
        $codAvailability = [];
        foreach ($rates as $candidate) {
            $candidatePromo = $candidate === $rate ? $promotion : $this->promotions->apply([
                ...$promotionCart,
                'shipping_fee' => $candidate->cost,
            ], $selection['voucher_code'] ?? null);
            $codAvailability[$candidate->courier][$candidate->service] = isset($address['area_code']) && $this->cod->evaluate([
                'area_code' => $address['area_code'],
                'total' => $quote->subtotal - $candidatePromo->discountTotal + $candidate->cost - $candidatePromo->shippingDiscount,
                'product_ids' => array_column($quote->lines, 'product_id'), 'customer_id' => $viewer?->id,
            ])->available;
        }
        $codEligible = $rate !== null && ($codAvailability[$rate->courier][$rate->service] ?? false);
        if (($selection['payment_method'] ?? null) === 'cod' && ! $codEligible) {
            throw ValidationException::withMessages(['payment_method' => 'COD tidak tersedia untuk alamat, produk, nilai, atau profil ini. Pilih pembayaran online.']);
        }

        return [
            'lines' => $discounted, 'subtotal' => $quote->subtotal, 'discount_total' => $promotion->discountTotal,
            'shipping_fee' => $shippingFee, 'total' => $total, 'voucher_codes' => $promotion->voucherCodes,
            'weight_gram' => $quote->weightGram, 'rates' => $rates, 'selected_rate' => $rate,
            'cod_eligible' => $codEligible, 'cod_by_rate' => $codAvailability, 'agent_snapshot' => [
                'applies' => $rules->applies, 'level' => $rules->level, 'min_order_qty' => $rules->minOrderQty,
            ],
        ];
    }
}
