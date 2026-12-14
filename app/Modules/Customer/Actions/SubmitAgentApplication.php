<?php

namespace App\Modules\Customer\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Customer\Domain\AgentProfile;
use App\Modules\Customer\Domain\AgentStatus;
use App\Modules\Customer\Domain\AgentStatusHistory;
use App\Modules\Customer\Domain\Exceptions\AgentRuleViolation;
use Illuminate\Support\Facades\DB;

/**
 * Pelanggan mengajukan diri sebagai agen; pengajuan ditolak boleh diajukan ulang
 * (rejected ke pending, FSD 5.3.6).
 */
final class SubmitAgentApplication
{
    public function __construct(private readonly AuditLog $auditLog) {}

    /**
     * @param  array{business_name: string, phone: string, city: string, sales_channel?: string|null}  $data
     */
    public function handle(User $user, array $data): AgentProfile
    {
        return DB::transaction(function () use ($user, $data): AgentProfile {
            $profile = AgentProfile::query()->where('user_id', $user->id)->lockForUpdate()->first();
            $before = $profile?->status;

            if ($profile !== null && ! $profile->status->canMoveTo(AgentStatus::Pending)) {
                throw AgentRuleViolation::alreadyApplied($profile->status);
            }

            $profile ??= new AgentProfile(['user_id' => $user->id]);
            $profile->forceFill(['user_id' => $user->id]);
            $profile->fill($data);
            $profile->forceFill([
                'status' => AgentStatus::Pending,
                'status_reason' => null,
                'status_changed_at' => now(),
            ])->save();

            AgentStatusHistory::record($profile, $before, AgentStatus::Pending, $user);

            $this->auditLog->record(
                actorRole: $user->role->value,
                actorId: $user->id,
                action: 'agent.applied',
                objectType: 'agent',
                objectId: (string) $profile->id,
                before: $before !== null ? ['status' => $before->value] : null,
                after: ['status' => AgentStatus::Pending->value],
            );

            return $profile;
        });
    }
}
