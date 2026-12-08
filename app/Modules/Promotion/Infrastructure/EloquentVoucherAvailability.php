<?php

namespace App\Modules\Promotion\Infrastructure;

use App\Modules\Catalog\Contracts\CheckoutCatalog;
use App\Modules\Catalog\Contracts\CheckoutSku;
use App\Modules\Catalog\Contracts\ProductCategories;
use App\Modules\Promotion\Contracts\VoucherAvailability;
use App\Modules\Promotion\Domain\Voucher;
use App\Modules\Promotion\Domain\VoucherRedeemer;
use App\Modules\Promotion\Domain\VoucherRedemption;
use App\Modules\Promotion\Domain\VoucherTarget;
use App\Modules\Promotion\Domain\VoucherTargetType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Indikasi promo pada cart (AC-3.8).
 *
 * Hanya menghitung voucher yang benar-benar relevan dengan isi cart:
 * sedang berjalan, minimum belanja terpenuhi, target cocok, dan kuota masih
 * tersedia. Validasi penuh tetap di checkout (Story 13.2).
 */
final class EloquentVoucherAvailability implements VoucherAvailability
{
    public function __construct(
        private readonly CheckoutCatalog $catalog,
        private readonly ProductCategories $categories,
    ) {}

    public function forCart(
        array $lines,
        int $subtotal,
        ?int $customerId,
        ?string $customerEmail,
    ): ?array {
        if ($lines === []) {
            return null;
        }

        $variantIds = array_map(static fn (array $line): int => (int) $line['variant_id'], $lines);
        /** @var array<int, CheckoutSku> $skus */
        $skus = $this->catalog->findMany($variantIds);

        $productByVariant = [];
        $productIds = [];

        foreach ($lines as $line) {
            $sku = $skus[(int) $line['variant_id']] ?? null;

            if ($sku !== null) {
                $productByVariant[(int) $line['variant_id']] = $sku->productId;
                $productIds[] = $sku->productId;
            }
        }

        $categories = $this->categories->forProducts(array_values(array_unique($productIds)));
        $redeemer = VoucherRedeemer::key($customerId, $customerEmail);

        $now = CarbonImmutable::now();

        $vouchers = Voucher::query()
            ->with('targets')
            ->where('is_active', true)
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now)
            ->orderBy('id')
            ->get();

        $relevant = 0;

        foreach ($vouchers as $voucher) {
            if ($subtotal < $voucher->min_spend) {
                continue;
            }

            if (! $this->matchesCart($voucher, $lines, $productByVariant, $categories)) {
                continue;
            }

            if (! $this->quotaAvailable($voucher, $redeemer)) {
                continue;
            }

            $relevant++;
        }

        if ($relevant === 0) {
            return null;
        }

        return [
            'label' => $relevant === 1 ? '1 voucher bisa dipakai' : "{$relevant} voucher bisa dipakai",
            'description' => 'Masukkan kode voucher pada langkah pengiriman & pembayaran.',
        ];
    }

    /**
     * @param  list<array{variant_id: int, line_total: int}>  $lines
     * @param  array<int, int>  $productByVariant
     * @param  array<int, int>  $categories
     */
    private function matchesCart(Voucher $voucher, array $lines, array $productByVariant, array $categories): bool
    {
        /** @var Collection<int, VoucherTarget> $targets */
        $targets = $voucher->targets;

        if ($targets->isEmpty()) {
            return $lines !== [];
        }

        foreach ($lines as $line) {
            $productId = $productByVariant[(int) $line['variant_id']] ?? null;

            if ($productId === null) {
                continue;
            }

            foreach ($targets as $target) {
                if ($target->target_type === VoucherTargetType::Product && $target->target_id === $productId) {
                    return true;
                }

                if ($target->target_type === VoucherTargetType::Category
                    && $target->target_id === ($categories[$productId] ?? null)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function quotaAvailable(Voucher $voucher, ?string $redeemer): bool
    {
        if (VoucherRedemption::query()->where('voucher_id', $voucher->id)->count() >= $voucher->total_quota) {
            return false;
        }

        if ($redeemer === null) {
            return true;
        }

        return VoucherRedemption::query()
            ->where('voucher_id', $voucher->id)
            ->where('redeemer_key', $redeemer)
            ->count() < $voucher->per_user_quota;
    }
}
