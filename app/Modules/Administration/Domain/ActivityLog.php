<?php

namespace App\Modules\Administration\Domain;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * @property int $id
 * @property string $actor_role
 * @property int|null $actor_id
 * @property string $action
 * @property string $object_type
 * @property string $object_id
 * @property array<string, mixed>|null $before
 * @property array<string, mixed>|null $after
 * @property string|null $reason
 * @property string|null $ip_address
 * @property CarbonImmutable $created_at
 */
#[Fillable(['actor_role', 'actor_id', 'action', 'object_type', 'object_id', 'before_state', 'after_state', 'reason', 'ip_address_masked', 'created_at'])]
class ActivityLog extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Activity log tidak boleh diubah.'));
        static::deleting(fn () => throw new LogicException('Activity log tidak boleh dihapus.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'before_state' => 'array',
            'after_state' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
