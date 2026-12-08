<?php

namespace App\Modules\Return\Domain;

use Database\Factories\ReturnStatusHistoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * @property int $id
 * @property string $transition
 * @property string|null $from_status
 * @property string $to_status
 * @property string|null $reason
 */
#[Fillable(['transition', 'from_status', 'to_status', 'actor_id', 'reason', 'created_at'])]
class ReturnStatusHistory extends Model
{
    /** @use HasFactory<ReturnStatusHistoryFactory> */
    use HasFactory;

    public $timestamps = false;

    protected static function newFactory(): ReturnStatusHistoryFactory
    {
        return ReturnStatusHistoryFactory::new();
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Riwayat retur bersifat append-only.'));
        static::deleting(fn () => throw new LogicException('Riwayat retur bersifat append-only.'));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }
}
