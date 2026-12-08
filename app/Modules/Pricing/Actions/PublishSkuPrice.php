<?php

namespace App\Modules\Pricing\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Pricing\Domain\Exceptions\PriceApprovalViolation;
use App\Modules\Pricing\Domain\PriceApproval;
use App\Modules\Pricing\Domain\PriceApprovalStatus;
use App\Modules\Pricing\Domain\PriceChannel;
use App\Modules\Pricing\Domain\PublishPriceResult;
use App\Modules\Pricing\Domain\SkuPriceList;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Menerbitkan harga retail atau price list agen dengan referensi versi HPP aktif
 * dan tanggal efektif (Story 10.3: AC-10.4, FR-029, BRULE-13, BRULE-26).
 *
 * Bila margin di bawah floor dan belum ada approval `price_below_floor` yang disetujui,
 * harga baru tidak diterbitkan (harga lama tetap berlaku) dan antrean approval dibuat.
 */
final class PublishSkuPrice
{
    public function __construct(
        private readonly SimulatePricing $simulate,
        private readonly RequestPriceBelowFloorApproval $requestApproval,
        private readonly AuditLog $auditLog,
    ) {}

    public function handle(
        ProductVariant $variant,
        PriceChannel $channel,
        int $price,
        CarbonImmutable $effectiveFrom,
        User $actor,
        ?string $agentLevelCode = null,
        ?string $notes = null,
        ?PriceApproval $approval = null,
    ): PublishPriceResult {
        if ($price <= 0) {
            throw new InvalidArgumentException('Harga jual harus lebih besar dari nol.');
        }

        $normalizedLevel = $channel === PriceChannel::Agent ? trim((string) $agentLevelCode) : null;

        if ($channel === PriceChannel::Agent && ($normalizedLevel === null || $normalizedLevel === '')) {
            throw new InvalidArgumentException('Level agen wajib dipilih untuk price list agen.');
        }

        return DB::transaction(function () use (
            $variant,
            $channel,
            $normalizedLevel,
            $price,
            $effectiveFrom,
            $actor,
            $notes,
            $approval,
        ): PublishPriceResult {
            ProductVariant::query()->whereKey($variant->id)->lockForUpdate()->first();

            $simulation = $this->simulate->handle(
                variantId: $variant->id,
                channel: $channel,
                price: $price,
                at: $effectiveFrom->isFuture() ? now() : $effectiveFrom,
            );

            if ($simulation->hpp === null || $simulation->hppVersionId === null) {
                throw PriceApprovalViolation::missingHpp();
            }

            $hasValidApproval = $approval !== null
                && $approval->status === PriceApprovalStatus::Approved
                && $approval->product_variant_id === $variant->id
                && $approval->channel === $channel
                && $approval->agent_level_code === $normalizedLevel
                && $approval->proposed_price === $price;

            if ($simulation->belowFloor && ! $hasValidApproval) {
                $currentPrice = $this->currentEffectivePrice($variant, $channel, $normalizedLevel);
                $reason = $notes !== null && trim($notes) !== ''
                    ? trim($notes)
                    : sprintf('Usulan harga %s di bawah floor margin', $channel->label());

                $pending = $this->requestApproval->handle(
                    variant: $variant,
                    channel: $channel,
                    proposedPrice: $price,
                    actor: $actor,
                    reason: $reason,
                    agentLevelCode: $normalizedLevel,
                    effectiveFrom: $effectiveFrom,
                    currentPrice: $currentPrice,
                    simulation: $simulation,
                );

                return new PublishPriceResult(published: null, pendingApproval: $pending);
            }

            $previous = SkuPriceList::query()
                ->where('product_variant_id', $variant->id)
                ->where('channel', $channel->value)
                ->when(
                    $normalizedLevel === null,
                    fn ($query) => $query->whereNull('agent_level_code'),
                    fn ($query) => $query->where('agent_level_code', $normalizedLevel),
                )
                ->orderByDesc('effective_from')
                ->orderByDesc('id')
                ->first();

            $entry = SkuPriceList::query()->create([
                'product_variant_id' => $variant->id,
                'channel' => $channel,
                'agent_level_code' => $normalizedLevel,
                'hpp_version_id' => $simulation->hppVersionId,
                'price' => $price,
                'margin_bps' => $simulation->marginBps,
                'effective_from' => $effectiveFrom->utc(),
                'price_approval_id' => $approval?->id,
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                'created_by' => $actor->id,
                'created_at' => now(),
            ]);

            $this->auditLog->record(
                actorId: $actor->id,
                actorRole: $actor->role->value,
                action: 'pricing.price_published',
                objectType: 'sku_price',
                objectId: $variant->sku,
                before: $previous !== null
                    ? [
                        'price' => $previous->price,
                        'hpp_version_id' => $previous->hpp_version_id,
                        'effective_from' => $previous->effective_from->toIso8601String(),
                    ]
                    : ['price' => $channel === PriceChannel::Retail ? $variant->price_retail : null],
                after: [
                    'channel' => $channel->value,
                    'agent_level_code' => $normalizedLevel,
                    'price' => $price,
                    'hpp_version_id' => $simulation->hppVersionId,
                    'margin_bps' => $simulation->marginBps,
                    'effective_from' => $entry->effective_from->toIso8601String(),
                    'price_approval_id' => $approval?->id,
                ],
                reason: $notes,
                reference: $variant->sku,
            );

            return new PublishPriceResult(published: $entry, pendingApproval: null);
        });
    }

    private function currentEffectivePrice(ProductVariant $variant, PriceChannel $channel, ?string $agentLevelCode): int
    {
        $existing = SkuPriceList::query()
            ->where('product_variant_id', $variant->id)
            ->where('channel', $channel->value)
            ->when(
                $agentLevelCode === null,
                fn ($query) => $query->whereNull('agent_level_code'),
                fn ($query) => $query->where('agent_level_code', $agentLevelCode),
            )
            ->where('effective_from', '<=', now())
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();

        return $existing !== null ? $existing->price : $variant->price_retail;
    }
}
