<?php

namespace App\Modules\Pricing\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Pricing\Domain\Exceptions\PriceApprovalViolation;
use App\Modules\Pricing\Domain\PriceApproval;
use App\Modules\Pricing\Domain\PriceApprovalStatus;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan owner terhadap permintaan approval `price_below_floor` (AC-10.5, BRULE-13, AD-2).
 */
final class DecidePriceApproval
{
    public function __construct(
        private readonly AuditLog $auditLog,
    ) {}

    public function approve(PriceApproval $approval, User $owner, ?string $reason = null, ?string $ipAddress = null): PriceApproval
    {
        return $this->decide($approval, $owner, PriceApprovalStatus::Approved, $reason, $ipAddress);
    }

    public function reject(PriceApproval $approval, User $owner, string $reason, ?string $ipAddress = null): PriceApproval
    {
        return $this->decide($approval, $owner, PriceApprovalStatus::Rejected, $reason, $ipAddress);
    }

    private function decide(
        PriceApproval $approval,
        User $owner,
        PriceApprovalStatus $next,
        ?string $reason,
        ?string $ipAddress,
    ): PriceApproval {
        if ($owner->role !== UserRole::Owner) {
            throw PriceApprovalViolation::ownerOnly();
        }

        $trimmedReason = $reason !== null ? trim($reason) : null;

        if ($next === PriceApprovalStatus::Rejected && ($trimmedReason === null || $trimmedReason === '')) {
            throw PriceApprovalViolation::reasonRequired();
        }

        return DB::transaction(function () use ($approval, $owner, $next, $trimmedReason, $ipAddress): PriceApproval {
            /** @var PriceApproval $locked */
            $locked = PriceApproval::query()->lockForUpdate()->findOrFail($approval->id);

            if (! $locked->status->canMoveTo($next)) {
                throw PriceApprovalViolation::alreadyDecided($locked->status);
            }

            $before = ['status' => $locked->status->value];

            $locked->forceFill([
                'status' => $next,
                'decided_by' => $owner->id,
                'decision_reason' => $trimmedReason,
                'decided_at' => now(),
            ])->save();

            $this->auditLog->record(
                actorId: $owner->id,
                actorRole: $owner->role->value,
                action: 'pricing.approval_'.$next->value,
                objectType: 'price_approval',
                objectId: (string) $locked->id,
                before: $before,
                after: [
                    'status' => $next->value,
                    'approval_type' => $locked->approval_type,
                    'proposed_price' => $locked->proposed_price,
                    'margin_bps' => $locked->margin_bps,
                    'floor_margin_bps' => $locked->floor_margin_bps,
                ],
                reason: $trimmedReason ?? $locked->reason,
                ipAddress: $ipAddress,
                reference: $locked->variant?->sku,
            );

            return $locked->refresh();
        });
    }
}
