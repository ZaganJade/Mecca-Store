<?php

namespace App\Modules\Customer\Domain;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Riwayat status agen: dari, ke, aktor, alasan, waktu. Append-only (DAT-09, BRULE-26).
 *
 * @property int $id
 * @property int $agent_profile_id
 * @property AgentStatus|null $from_status
 * @property AgentStatus $to_status
 * @property int|null $actor_id
 * @property string $actor_role
 * @property string|null $reason
 * @property CarbonImmutable $created_at
 */
#[Fillable(['agent_profile_id', 'from_status', 'to_status', 'actor_id', 'actor_role', 'reason', 'created_at'])]
class AgentStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Riwayat status agen tidak boleh diubah.'));
        static::deleting(fn () => throw new LogicException('Riwayat status agen tidak boleh dihapus.'));
    }

    public static function record(AgentProfile $profile, ?AgentStatus $from, AgentStatus $to, User $actor, ?string $reason = null): self
    {
        return self::query()->create([
            'agent_profile_id' => $profile->id,
            'from_status' => $from,
            'to_status' => $to,
            'actor_id' => $actor->id,
            'actor_role' => $actor->role->value,
            'reason' => $reason,
            'created_at' => now(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => AgentStatus::class,
            'to_status' => AgentStatus::class,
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
