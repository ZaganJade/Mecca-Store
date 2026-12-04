<?php

namespace App\Modules\Customer\Domain;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Catatan layanan pelanggan (FR-032, UC-017). Append-only: admin boleh menambah
 * catatan, tapi tidak mengubah atau menghapus yang sudah ada (BRULE-26).
 *
 * @property int $id
 * @property int $customer_id
 * @property int|null $author_id
 * @property string $note
 * @property string|null $order_number
 * @property CarbonInterface $created_at
 */
#[Fillable(['customer_id', 'author_id', 'note', 'order_number'])]
class CustomerServiceNote extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Catatan layanan bersifat append-only.'));
        static::deleting(fn () => throw new LogicException('Catatan layanan bersifat append-only.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
