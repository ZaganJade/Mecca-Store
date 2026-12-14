<?php

namespace App\Modules\Promotion\Domain;

use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\VoucherFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Voucher diskon item atau subsidi ongkir (FR-011, BRULE-18, DAT-30).
 *
 * Nilai uang selalu integer rupiah (AD-10). `value` adalah potongan untuk
 * voucher `item` dan plafon subsidi untuk voucher `free_shipping`.
 * `starts_at`/`ends_at` disimpan UTC; tampilan dikonversi ke Asia/Jakarta.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property VoucherType $type
 * @property int $value
 * @property int $min_spend
 * @property int $total_quota
 * @property int $per_user_quota
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property bool $is_active
 * @property int|null $created_by
 */
#[Fillable([
    'code', 'name', 'type', 'value', 'min_spend', 'total_quota',
    'per_user_quota', 'starts_at', 'ends_at', 'is_active', 'created_by',
])]
class Voucher extends Model
{
    /** @use HasFactory<VoucherFactory> */
    use HasFactory;

    protected static function newFactory(): VoucherFactory
    {
        return VoucherFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => VoucherType::class,
            'value' => 'integer',
            'min_spend' => 'integer',
            'total_quota' => 'integer',
            'per_user_quota' => 'integer',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<VoucherTarget, $this>
     */
    public function targets(): HasMany
    {
        return $this->hasMany(VoucherTarget::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @param  Builder<Voucher>  $query
     */
    public function scopeEnabled(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Voucher aktif secara flag dan berada di dalam periode berlaku.
     */
    public function isRunningAt(CarbonInterface $moment): bool
    {
        return $this->is_active
            && $this->starts_at->lessThanOrEqualTo($moment)
            && $this->ends_at->greaterThanOrEqualTo($moment);
    }

    /**
     * Status turunan untuk tampilan admin (server-side, bukan dihitung React).
     */
    public function statusAt(CarbonInterface $moment): string
    {
        return match (true) {
            ! $this->is_active => 'inactive',
            $this->starts_at->isFuture() => 'scheduled',
            $this->ends_at->isPast() => 'expired',
            default => 'active',
        };
    }

    /**
     * Kode voucher aktif lain bertipe sama yang periode dan targetnya tumpang tindih
     * dengan voucher ini (UC-019: konfigurasi tumpang tindih diberi warning, tidak diblokir).
     * Voucher tanpa target berlaku untuk semua produk.
     *
     * @return list<string>
     */
    public function overlappingCodes(): array
    {
        $this->loadMissing('targets');
        $mine = $this->targets->map(fn (VoucherTarget $t): string => $t->target_type->value.':'.$t->target_id)->all();

        return array_values(self::query()
            ->with('targets')
            ->enabled()
            ->whereKeyNot($this->id)
            ->where('type', $this->type)
            ->where('starts_at', '<=', $this->ends_at)
            ->where('ends_at', '>=', $this->starts_at)
            ->orderBy('code')
            ->get()
            ->filter(function (Voucher $other) use ($mine): bool {
                $theirs = $other->targets->map(fn (VoucherTarget $t): string => $t->target_type->value.':'.$t->target_id)->all();

                // ponytail: target kategori vs produk di kategori itu tidak dibandingkan; cukup sama persis atau salah satu tanpa target.
                return $mine === [] || $theirs === [] || array_intersect($mine, $theirs) !== [];
            })
            ->map(fn (Voucher $other): string => $other->code)
            ->all());
    }
}
