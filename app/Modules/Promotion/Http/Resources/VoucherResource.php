<?php

namespace App\Modules\Promotion\Http\Resources;

use App\Modules\Promotion\Domain\Voucher;
use App\Modules\Promotion\Domain\VoucherTarget;
use App\Support\JakartaTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Voucher */
class VoucherResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Voucher $voucher */
        $voucher = $this->resource;
        $voucher->loadMissing('targets');

        $status = $voucher->statusAt(now());

        return [
            'id' => $voucher->id,
            'code' => $voucher->code,
            'name' => $voucher->name,
            'type' => $voucher->type->value,
            'type_label' => $voucher->type->label(),
            'value' => $voucher->value,
            'min_spend' => $voucher->min_spend,
            'total_quota' => $voucher->total_quota,
            'per_user_quota' => $voucher->per_user_quota,
            'starts_at' => JakartaTime::format($voucher->starts_at, 'd M Y'),
            'ends_at' => JakartaTime::format($voucher->ends_at, 'd M Y'),
            'starts_at_input' => $voucher->starts_at->setTimezone('Asia/Jakarta')->toDateString(),
            'ends_at_input' => $voucher->ends_at->setTimezone('Asia/Jakarta')->toDateString(),
            'is_active' => $voucher->is_active,
            'status' => $status,
            'status_label' => $this->statusLabel($status),
            'targets' => $voucher->targets
                ->map(fn (VoucherTarget $target): array => [
                    'target_type' => $target->target_type->value,
                    'target_id' => $target->target_id,
                ])
                ->values()
                ->all(),
        ];
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'active' => 'Berjalan',
            'scheduled' => 'Terjadwal',
            'expired' => 'Berakhir',
            'inactive' => 'Nonaktif',
            default => $status,
        };
    }
}
