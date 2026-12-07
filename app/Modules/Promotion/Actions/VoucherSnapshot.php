<?php

namespace App\Modules\Promotion\Actions;

use App\Modules\Promotion\Domain\Voucher;
use App\Modules\Promotion\Domain\VoucherTarget;

/**
 * Snapshot voucher untuk activity log (BRULE-26, AD-5).
 *
 * Hanya memuat field kebijakan yang dapat berubah; tidak ada data pelanggan
 * atau rahasia yang ikut tercatat.
 */
final class VoucherSnapshot
{
    /**
     * @return array<string, mixed>
     */
    public static function of(Voucher $voucher): array
    {
        $voucher->loadMissing('targets');

        $targets = $voucher->targets
            ->map(fn (VoucherTarget $target): array => [
                'target_type' => $target->target_type->value,
                'target_id' => $target->target_id,
            ])
            ->sortBy(fn (array $target): string => $target['target_type'].':'.$target['target_id'])
            ->values()
            ->all();

        return [
            'code' => $voucher->code,
            'name' => $voucher->name,
            'type' => $voucher->type->value,
            'value' => $voucher->value,
            'min_spend' => $voucher->min_spend,
            'total_quota' => $voucher->total_quota,
            'per_user_quota' => $voucher->per_user_quota,
            'starts_at' => $voucher->starts_at->utc()->toIso8601String(),
            'ends_at' => $voucher->ends_at->utc()->toIso8601String(),
            'is_active' => $voucher->is_active,
            'targets' => $targets,
        ];
    }
}
