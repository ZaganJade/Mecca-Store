<?php

namespace App\Modules\Promotion\Actions;

use App\Modules\Catalog\Contracts\PromotionTargetCatalog;
use App\Modules\Promotion\Domain\Voucher;
use App\Modules\Promotion\Domain\VoucherTargetType;
use Illuminate\Validation\ValidationException;

/**
 * Menyinkronkan target produk/kategori voucher (FR-011).
 *
 * Target disimpan ulang sebagai satu set agar update bersifat idempotent.
 * Keberadaan target divalidasi di sini karena relasinya polymorphic.
 */
final class SyncVoucherTargets
{
    public function __construct(private readonly PromotionTargetCatalog $catalog) {}

    /**
     * @param  list<array{target_type: string, target_id: int|string}>  $targets
     */
    public function handle(Voucher $voucher, array $targets): void
    {
        $normalized = [];

        foreach ($targets as $target) {
            $type = VoucherTargetType::from((string) $target['target_type']);
            $targetId = (int) $target['target_id'];

            $exists = match ($type) {
                VoucherTargetType::Product => $this->catalog->productExists($targetId),
                VoucherTargetType::Category => $this->catalog->categoryExists($targetId),
            };

            if (! $exists) {
                throw ValidationException::withMessages([
                    'targets' => 'Target produk/kategori tidak ditemukan.',
                ]);
            }

            $normalized[$type->value.':'.$targetId] = [
                'target_type' => $type->value,
                'target_id' => $targetId,
            ];
        }

        $voucher->targets()->delete();

        if ($normalized !== []) {
            $voucher->targets()->createMany(array_values($normalized));
        }
    }
}
