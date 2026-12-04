<?php

namespace App\Modules\Customer\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Customer\Domain\AgentLevel;
use App\Modules\Customer\Domain\Exceptions\AgentRuleViolation;
use App\Modules\Identity\Domain\Enums\UserRole;
use Illuminate\Support\Facades\DB;

/**
 * Owner mengubah price list default per level (diskon bps dari harga retail),
 * minimum order, dan visibilitas stok (FR-033, BRULE-11). Berlaku untuk order
 * berikutnya; order lama tetap memakai snapshot.
 */
final class UpdateAgentLevel
{
    public function __construct(private readonly AuditLog $auditLog) {}

    /**
     * @param  array{label: string, discount_bps: int, min_order_qty: int, stock_visibility: string}  $data
     */
    public function handle(AgentLevel $level, array $data, User $owner): AgentLevel
    {
        if ($owner->role !== UserRole::Owner) {
            throw AgentRuleViolation::ownerOnly();
        }

        return DB::transaction(function () use ($level, $data, $owner): AgentLevel {
            $level = AgentLevel::query()->lockForUpdate()->findOrFail($level->id);
            $before = $level->toRule();

            $level->fill($data)->save();

            $this->auditLog->record(
                actorRole: $owner->role->value,
                actorId: $owner->id,
                action: 'agent.level_rules_changed',
                objectType: 'agent_level',
                objectId: $level->code,
                before: $before,
                after: $level->toRule(),
            );

            return $level;
        });
    }
}
