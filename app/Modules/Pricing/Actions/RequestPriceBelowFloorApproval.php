<?php

namespace App\Modules\Pricing\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Pricing\Domain\Exceptions\PriceApprovalViolation;
use App\Modules\Pricing\Domain\PriceApproval;
use App\Modules\Pricing\Domain\PriceApprovalStatus;
use App\Modules\Pricing\Domain\PriceChannel;
use App\Modules\Pricing\Domain\PricingSimulation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Mengajukan approval `price_below_floor` saat harga usulan di bawah floor margin (AC-10.5, BRULE-13).
 *
 * Tanpa approval owner, harga lama tetap berlaku (PRD §12A).
 */
final class RequestPriceBelowFloorApproval
{
    public function __construct(
        private readonly SimulatePricing $simulate,
        private readonly AuditLog $auditLog,
    ) {}

    public function handle(
        ProductVariant $variant,
        PriceChannel $channel,
        int $proposedPrice,
        User $actor,
        string $reason,
        ?string $agentLevelCode = null,
        ?CarbonImmutable $effectiveFrom = null,
        ?int $currentPrice = null,
        ?string $ipAddress = null,
        ?PricingSimulation $simulation = null,
    ): PriceApproval {
        $trimmedReason = trim($reason);

        if ($trimmedReason === '') {
            throw PriceApprovalViolation::reasonRequired();
        }

        return DB::transaction(function () use (
            $variant,
            $channel,
            $proposedPrice,
            $actor,
            $trimmedReason,
            $agentLevelCode,
            $effectiveFrom,
            $currentPrice,
            $ipAddress,
            $simulation,
        ): PriceApproval {
            ProductVariant::query()->whereKey($variant->id)->lockForUpdate()->first();

            $simulation ??= $this->simulate->handle(
                variantId: $variant->id,
                channel: $channel,
                price: $proposedPrice,
            );

            if ($simulation->hpp === null || $simulation->marginBps === null) {
                throw PriceApprovalViolation::missingHpp();
            }

            if (! $simulation->belowFloor) {
                throw PriceApprovalViolation::notBelowFloor();
            }

            $approval = PriceApproval::query()->create([
                'approval_type' => PriceApproval::TYPE_BELOW_FLOOR,
                'product_variant_id' => $variant->id,
                'channel' => $channel,
                'agent_level_code' => $channel === PriceChannel::Agent ? $agentLevelCode : null,
                'hpp_version_id' => $simulation->hppVersionId,
                'hpp_snapshot' => $simulation->hpp,
                'current_price' => $currentPrice ?? ($channel === PriceChannel::Retail ? $variant->price_retail : null),
                'proposed_price' => $proposedPrice,
                'margin_bps' => $simulation->marginBps,
                'floor_margin_bps' => $simulation->floorMarginBps,
                'effective_from' => $effectiveFrom?->utc(),
                'status' => PriceApprovalStatus::Pending,
                'reason' => $trimmedReason,
                'requested_by' => $actor->id,
            ]);

            $this->auditLog->record(
                actorId: $actor->id,
                actorRole: $actor->role->value,
                action: 'pricing.approval_requested',
                objectType: 'price_approval',
                objectId: (string) $approval->id,
                before: ['price' => $approval->current_price],
                after: [
                    'approval_type' => PriceApproval::TYPE_BELOW_FLOOR,
                    'sku' => $variant->sku,
                    'channel' => $channel->value,
                    'agent_level_code' => $approval->agent_level_code,
                    'proposed_price' => $proposedPrice,
                    'margin_bps' => $simulation->marginBps,
                    'floor_margin_bps' => $simulation->floorMarginBps,
                    'status' => PriceApprovalStatus::Pending->value,
                ],
                reason: $trimmedReason,
                ipAddress: $ipAddress,
                reference: $variant->sku,
            );

            return $approval->refresh();
        });
    }
}
