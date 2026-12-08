<?php

namespace App\Modules\Promotion\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pemakaian voucher pada satu order (FR-011, BRULE-18, BRULE-29).
 *
 * Baris ini adalah sumber kebenaran kuota total dan kuota per pengguna;
 * dibuat di dalam transaksi pembentukan order agar pengurangan kuota atomic.
 * `redeemer_key` memakai id akun atau hash email tamu sehingga tidak
 * menyimpan email mentah di tabel promosi. Relasi ke order sengaja tidak
 * dibuat karena modul Promotion tidak membaca tabel Order (AD-9).
 *
 * @property int $id
 * @property int $voucher_id
 * @property int $order_id
 * @property string $redeemer_key
 * @property int $amount
 * @property CarbonImmutable $created_at
 */
#[Fillable(['voucher_id', 'order_id', 'redeemer_key', 'amount'])]
class VoucherRedemption extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'voucher_id' => 'integer',
            'order_id' => 'integer',
            'amount' => 'integer',
            'created_at' => 'immutable_datetime',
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
