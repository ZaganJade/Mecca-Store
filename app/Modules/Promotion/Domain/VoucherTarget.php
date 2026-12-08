<?php

namespace App\Modules\Promotion\Domain;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Target produk/kategori untuk sebuah voucher (FR-011, DAT-31).
 *
 * `target_id` menunjuk ke `products.id` atau `categories.id` sesuai
 * `target_type`; integritasnya divalidasi di action karena polymorphic.
 *
 * @property int $id
 * @property int $voucher_id
 * @property VoucherTargetType $target_type
 * @property int $target_id
 */
#[Fillable(['voucher_id', 'target_type', 'target_id'])]
class VoucherTarget extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_type' => VoucherTargetType::class,
            'target_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Voucher, $this>
     */
    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }
}
