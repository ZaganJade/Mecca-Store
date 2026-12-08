<?php

namespace App\Modules\Promotion\Infrastructure;

use App\Modules\Administration\Contracts\Settings;
use App\Modules\Catalog\Contracts\ProductCategories;
use App\Modules\Promotion\Contracts\OrderAttribution;
use App\Modules\Promotion\Contracts\PromotionEvaluator;
use App\Modules\Promotion\Contracts\PromotionResult;
use App\Modules\Promotion\Domain\Voucher;
use App\Modules\Promotion\Domain\VoucherRedeemer;
use App\Modules\Promotion\Domain\VoucherRedemption;
use App\Modules\Promotion\Domain\VoucherTarget;
use App\Modules\Promotion\Domain\VoucherTargetType;
use App\Modules\Promotion\Domain\VoucherType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Evaluator voucher produksi (AD-14) untuk Checkout (FR-011, BRULE-18/29).
 *
 * Tanggung jawab:
 * - menegakkan kebijakan stacking `promo.max_vouchers` (AC-13.2);
 * - memvalidasi periode, kuota total/per pengguna, minimum belanja, dan
 *   target produk/kategori (AC-13.3);
 * - menghitung diskon item dan subsidi ongkir dengan alokasi proporsional
 *   ke nilai item, sisa pembulatan ke item bernilai terbesar (AD-10).
 *
 * Pengurangan kuota yang atomic dilakukan `VoucherRedemptions` saat order
 * terbentuk; evaluator hanya membaca sisa kuota untuk validasi awal.
 */
final class VoucherPromotionEvaluator implements PromotionEvaluator
{
    private const MAX_CODES = 5;

    public function __construct(
        private readonly Settings $settings,
        private readonly OrderAttribution $attribution,
        private readonly ProductCategories $categories,
    ) {}

    public function apply(array $cart, ?string $code): PromotionResult
    {
        $codes = $this->normalizeCodes($cart['voucher_codes'] ?? [], $code);

        if ($codes === []) {
            return new PromotionResult([], 0, 0, [], $this->attribution->current()->toArray());
        }

        if (! empty($cart['agent_prices'])) {
            throw $this->invalid('Voucher retail tidak dapat dipakai pada pesanan dengan harga agen.');
        }

        $lines = $this->normalizeLines($cart['lines'] ?? []);
        $subtotal = (int) ($cart['subtotal'] ?? 0);
        $shippingFee = max(0, (int) ($cart['shipping_fee'] ?? 0));

        $vouchers = Voucher::query()
            ->with('targets')
            ->whereIn('code', $codes)
            ->get()
            ->keyBy('code');

        $applied = [];

        foreach ($codes as $candidate) {
            $voucher = $vouchers->get($candidate);

            if (! $voucher instanceof Voucher) {
                throw $this->invalid("Kode voucher {$candidate} tidak ditemukan.");
            }

            $applied[] = $voucher;
        }

        $this->assertStacking($applied, $codes);

        $categories = $this->categories->forProducts(
            array_values(array_unique(array_map(static fn (array $line): int => $line['product_id'], $lines))),
        );
        $redeemer = VoucherRedeemer::key(
            isset($cart['customer_id']) ? (int) $cart['customer_id'] : null,
            isset($cart['customer_email']) ? (string) $cart['customer_email'] : null,
        );
        $now = CarbonImmutable::now();

        $lineDiscounts = [];
        $itemDiscountTotal = 0;
        $shippingDiscount = 0;

        foreach ($applied as $voucher) {
            $this->assertUsable($voucher, $subtotal, $now, $redeemer);

            if ($voucher->type === VoucherType::FreeShipping) {
                $available = max(0, $shippingFee - $shippingDiscount);
                $shippingDiscount += min($voucher->value, $available);

                continue;
            }

            $eligible = array_values(array_filter(
                $lines,
                fn (array $line): bool => $this->matchesTargets($voucher, $line, $categories),
            ));

            if ($eligible === []) {
                throw $this->invalid("Voucher {$voucher->code} tidak berlaku untuk produk di keranjang.");
            }

            $capacity = 0;

            foreach ($eligible as $line) {
                $capacity += max(0, $line['line_total'] - ($lineDiscounts[$line['sku_id']] ?? 0));
            }

            $discount = min($voucher->value, $capacity);

            if ($discount < 1) {
                throw $this->invalid("Voucher {$voucher->code} tidak menyisakan nilai yang dapat didiskon.");
            }

            $this->allocate($discount, $eligible, $lineDiscounts);
            $itemDiscountTotal += $discount;
        }

        return new PromotionResult(
            $lineDiscounts,
            $itemDiscountTotal,
            $shippingDiscount,
            $codes,
            $this->attribution->current()->toArray(),
        );
    }

    /**
     * @param  array<int|string, mixed>  $fromCart
     * @return list<string>
     */
    private function normalizeCodes(array $fromCart, ?string $code): array
    {
        $raw = array_values($fromCart);

        if ($code !== null) {
            $raw[] = $code;
        }

        $codes = [];

        foreach ($raw as $candidate) {
            $value = strtoupper(trim((string) $candidate));

            if ($value === '') {
                continue;
            }

            if (! in_array($value, $codes, true)) {
                $codes[] = $value;
            }
        }

        if (count($codes) > self::MAX_CODES) {
            throw $this->invalid('Terlalu banyak kode voucher dalam satu pesanan.');
        }

        return $codes;
    }

    /**
     * @param  array<int|string, mixed>  $lines
     * @return list<array{sku_id: int, product_id: int, line_total: int}>
     */
    private function normalizeLines(array $lines): array
    {
        $result = [];

        foreach (array_values($lines) as $line) {
            if (! is_array($line) || ! isset($line['sku_id'])) {
                continue;
            }

            $result[] = [
                'sku_id' => (int) $line['sku_id'],
                'product_id' => (int) ($line['product_id'] ?? 0),
                'line_total' => max(0, (int) ($line['line_total'] ?? 0)),
            ];
        }

        return $result;
    }

    /**
     * @param  list<Voucher>  $vouchers
     * @param  list<string>  $codes
     */
    private function assertStacking(array $vouchers, array $codes): void
    {
        $limits = $this->limits();
        $counts = [VoucherType::Item->value => 0, VoucherType::FreeShipping->value => 0];

        foreach ($vouchers as $voucher) {
            $counts[$voucher->type->value]++;
        }

        if ($counts[VoucherType::Item->value] > $limits['item']) {
            throw $this->invalid($limits['item'] === 0
                ? 'Voucher diskon item tidak diizinkan pada pesanan ini.'
                : "Maksimal {$limits['item']} voucher diskon item per pesanan.");
        }

        if ($counts[VoucherType::FreeShipping->value] > $limits['free_shipping']) {
            throw $this->invalid($limits['free_shipping'] === 0
                ? 'Voucher subsidi ongkir tidak diizinkan pada pesanan ini.'
                : "Maksimal {$limits['free_shipping']} voucher subsidi ongkir per pesanan.");
        }

        if (count($codes) !== count($vouchers)) {
            throw $this->invalid('Kode voucher tidak valid.');
        }
    }

    private function assertUsable(Voucher $voucher, int $subtotal, CarbonImmutable $now, ?string $redeemer): void
    {
        if (! $voucher->is_active) {
            throw $this->invalid("Voucher {$voucher->code} sedang tidak aktif.");
        }

        if (! $voucher->isRunningAt($now)) {
            throw $this->invalid("Voucher {$voucher->code} belum berlaku atau sudah berakhir.");
        }

        if ($subtotal < $voucher->min_spend) {
            throw $this->invalid("Voucher {$voucher->code} memerlukan minimum belanja.");
        }

        $used = VoucherRedemption::query()->where('voucher_id', $voucher->id)->count();

        if ($used >= $voucher->total_quota) {
            throw $this->invalid("Kuota voucher {$voucher->code} sudah habis.");
        }

        if ($redeemer !== null) {
            $usedByRedeemer = VoucherRedemption::query()
                ->where('voucher_id', $voucher->id)
                ->where('redeemer_key', $redeemer)
                ->count();

            if ($usedByRedeemer >= $voucher->per_user_quota) {
                throw $this->invalid("Batas pemakaian voucher {$voucher->code} untuk akun ini sudah tercapai.");
            }
        }
    }

    /**
     * @param  array{sku_id: int, product_id: int, line_total: int}  $line
     * @param  array<int, int>  $categories  product_id => category_id
     */
    private function matchesTargets(Voucher $voucher, array $line, array $categories): bool
    {
        /** @var Collection<int, VoucherTarget> $targets */
        $targets = $voucher->targets;

        if ($targets->isEmpty()) {
            return true;
        }

        foreach ($targets as $target) {
            if ($target->target_type === VoucherTargetType::Product && $target->target_id === $line['product_id']) {
                return true;
            }

            if ($target->target_type === VoucherTargetType::Category
                && $target->target_id === ($categories[$line['product_id']] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Alokasi proporsional terhadap nilai item; sisa pembulatan ke item
     * bernilai terbesar (tie: sku terkecil) sesuai PRD §12A.
     *
     * @param  list<array{sku_id: int, product_id: int, line_total: int}>  $eligible
     * @param  array<int, int>  $lineDiscounts
     */
    private function allocate(int $discount, array $eligible, array &$lineDiscounts): void
    {
        $capacity = [];
        $totalCapacity = 0;

        foreach ($eligible as $line) {
            $sku = $line['sku_id'];
            $available = max(0, $line['line_total'] - ($lineDiscounts[$sku] ?? 0));
            $capacity[$sku] = $available;
            $totalCapacity += $available;
        }

        $target = min($discount, $totalCapacity);

        if ($target < 1 || $totalCapacity < 1) {
            return;
        }

        $allocated = [];
        $assigned = 0;

        foreach ($capacity as $sku => $available) {
            $share = intdiv($target * $available, $totalCapacity);
            $allocated[$sku] = $share;
            $assigned += $share;
        }

        $remainder = $target - $assigned;
        $order = array_keys($capacity);
        usort($order, static fn (int $left, int $right): int => ($capacity[$right] <=> $capacity[$left]) ?: ($left <=> $right));

        foreach ($order as $sku) {
            if ($remainder < 1) {
                break;
            }

            $room = $capacity[$sku] - $allocated[$sku];
            $extra = min($room, $remainder);
            $allocated[$sku] += $extra;
            $remainder -= $extra;
        }

        foreach ($allocated as $sku => $amount) {
            if ($amount > 0) {
                $lineDiscounts[$sku] = ($lineDiscounts[$sku] ?? 0) + $amount;
            }
        }
    }

    /**
     * @return array{item: int, free_shipping: int}
     */
    private function limits(): array
    {
        /** @var array<string, mixed> $raw */
        $raw = (array) $this->settings->get('promo.max_vouchers', ['item' => 1, 'free_shipping' => 1]);

        return [
            'item' => max(0, (int) ($raw['item'] ?? 1)),
            'free_shipping' => max(0, (int) ($raw['free_shipping'] ?? 1)),
        ];
    }

    private function invalid(string $message): ValidationException
    {
        return ValidationException::withMessages(['voucher_code' => $message]);
    }
}
