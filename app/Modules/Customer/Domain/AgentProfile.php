<?php

namespace App\Modules\Customer\Domain;

use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\AgentProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $business_name
 * @property string $phone
 * @property string $city
 * @property string|null $sales_channel
 * @property AgentStatus $status
 * @property string|null $level
 * @property int|null $min_order_qty
 * @property CarbonImmutable|null $effective_from
 * @property string|null $status_reason
 * @property int|null $decided_by
 * @property CarbonImmutable|null $status_changed_at
 * @property CarbonImmutable $created_at
 */
#[Fillable(['business_name', 'phone', 'city', 'sales_channel'])]
class AgentProfile extends Model
{
    /** @use HasFactory<AgentProfileFactory> */
    use HasFactory;

    protected static function newFactory(): AgentProfileFactory
    {
        return AgentProfileFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AgentStatus::class,
            'min_order_qty' => 'integer',
            'effective_from' => 'immutable_datetime',
            'status_changed_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<AgentLevel, $this>
     */
    public function agentLevel(): BelongsTo
    {
        return $this->belongsTo(AgentLevel::class, 'level', 'code');
    }

    /**
     * @return HasMany<AgentStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(AgentStatusHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * Aktif dan aturannya sudah berlaku (UC-018: aturan yang belum efektif tidak digunakan).
     */
    public function isEffectivelyActive(?CarbonImmutable $at = null): bool
    {
        return $this->status === AgentStatus::Active
            && $this->level !== null
            && $this->effective_from !== null
            && $this->effective_from->lessThanOrEqualTo($at ?? now());
    }
}
