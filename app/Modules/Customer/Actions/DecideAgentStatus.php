<?php

namespace App\Modules\Customer\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Customer\Domain\AgentLevels;
use App\Modules\Customer\Domain\AgentProfile;
use App\Modules\Customer\Domain\AgentStatus;
use App\Modules\Customer\Domain\AgentStatusHistory;
use App\Modules\Customer\Domain\Exceptions\AgentRuleViolation;
use App\Modules\Identity\Domain\Enums\UserRole;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Owner menetapkan status, level, minimum order, dan tanggal efektif agen
 * (UC-018, FSD 5.3.6, AKS-02). Admin hanya boleh membaca.
 */
final class DecideAgentStatus
{
    public function __construct(
        private readonly AgentLevels $levels,
        private readonly AuditLog $auditLog,
    ) {}

    public function changeStatus(
        AgentProfile $profile,
        AgentStatus $next,
        User $owner,
        ?string $reason = null,
        ?string $level = null,
        ?int $minOrderQty = null,
        ?CarbonImmutable $effectiveFrom = null,
    ): AgentProfile {
        $this->ensureOwner($owner);
        $reason = $reason !== null ? trim($reason) : null;

        if (in_array($next, [AgentStatus::Rejected, AgentStatus::Suspended], true) && ($reason === null || $reason === '')) {
            throw AgentRuleViolation::reasonRequired();
        }

        return DB::transaction(function () use ($profile, $next, $owner, $reason, $level, $minOrderQty, $effectiveFrom): AgentProfile {
            $profile = AgentProfile::query()->lockForUpdate()->findOrFail($profile->id);
            $before = $this->snapshot($profile);
            $from = $profile->status;

            if (! $profile->status->canMoveTo($next)) {
                throw AgentRuleViolation::transition($profile->status, $next);
            }

            if ($next === AgentStatus::Active) {
                $this->applyRules($profile, $level ?? $profile->level, $minOrderQty ?? $profile->min_order_qty, $effectiveFrom ?? $profile->effective_from);
                $profile->user->forceFill(['role' => UserRole::Agent])->save();
            }

            $profile->forceFill([
                'status' => $next,
                'status_reason' => $reason,
                'decided_by' => $owner->id,
                'status_changed_at' => now(),
            ])->save();

            AgentStatusHistory::record($profile, $from, $next, $owner, $reason);
            $this->audit($owner, 'agent.status_changed', $profile, $before, $reason);

            return $profile->refresh();
        });
    }

    /**
     * Ubah level, minimum order, atau tanggal efektif agen yang sudah active.
     */
    public function updateRules(AgentProfile $profile, User $owner, string $level, int $minOrderQty, CarbonImmutable $effectiveFrom): AgentProfile
    {
        $this->ensureOwner($owner);

        return DB::transaction(function () use ($profile, $owner, $level, $minOrderQty, $effectiveFrom): AgentProfile {
            $profile = AgentProfile::query()->lockForUpdate()->findOrFail($profile->id);
            $before = $this->snapshot($profile);

            $this->applyRules($profile, $level, $minOrderQty, $effectiveFrom);
            $profile->forceFill(['decided_by' => $owner->id])->save();

            $this->audit($owner, 'agent.level_changed', $profile, $before, null);

            return $profile->refresh();
        });
    }

    private function ensureOwner(User $user): void
    {
        if ($user->role !== UserRole::Owner) {
            throw AgentRuleViolation::ownerOnly();
        }
    }

    private function applyRules(AgentProfile $profile, ?string $level, ?int $minOrderQty, ?CarbonImmutable $effectiveFrom): void
    {
        if ($level === null || $minOrderQty === null || $minOrderQty < 1 || $effectiveFrom === null) {
            throw AgentRuleViolation::activationIncomplete();
        }

        if ($this->levels->find($level) === null) {
            throw AgentRuleViolation::unknownLevel($level);
        }

        $profile->forceFill([
            'level' => $level,
            'min_order_qty' => $minOrderQty,
            'effective_from' => $effectiveFrom->utc(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(AgentProfile $profile): array
    {
        return [
            'status' => $profile->status->value,
            'level' => $profile->level,
            'min_order_qty' => $profile->min_order_qty,
            'effective_from' => $profile->effective_from?->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, mixed>  $before
     */
    private function audit(User $owner, string $action, AgentProfile $profile, array $before, ?string $reason): void
    {
        $this->auditLog->record(
            actorRole: $owner->role->value,
            actorId: $owner->id,
            action: $action,
            objectType: 'agent',
            objectId: (string) $profile->id,
            before: $before,
            after: $this->snapshot($profile),
            reason: $reason,
        );
    }
}
