<?php

namespace App\Modules\Pricing\Actions;

use App\Modules\Administration\Contracts\Settings;
use App\Modules\Pricing\Contracts\HppLookup;
use App\Modules\Pricing\Domain\PriceChannel;
use App\Modules\Pricing\Domain\PricingMath;
use App\Modules\Pricing\Domain\PricingSimulation;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Menghitung simulasi margin (bps), profit per unit, dan status margin guard
 * berdasarkan versi HPP aktif dan floor margin dari Settings (AC-10.3, AC-10.5).
 */
final class SimulatePricing
{
    public function __construct(
        private readonly HppLookup $hppLookup,
        private readonly Settings $settings,
    ) {}

    public function handle(
        int $variantId,
        PriceChannel $channel,
        ?int $price = null,
        ?int $markupBps = null,
        ?DateTimeInterface $at = null,
    ): PricingSimulation {
        $effectiveAt = $at ?? now();
        $hppEntry = $this->hppLookup->effectiveAt([$variantId], $effectiveAt)[$variantId]
            ?? ['hpp' => null, 'is_complete' => false, 'hpp_version_id' => null];

        $hpp = $hppEntry['hpp'];
        $hppComplete = $hppEntry['is_complete'];
        $hppVersionId = $hppEntry['hpp_version_id'];
        $floorBps = (int) $this->settings->get($channel->floorSettingKey(), 0);

        $simulatedPrice = $this->resolvePrice($price, $markupBps, $hpp);
        $warnings = [];

        if ($hpp === null) {
            $warnings[] = 'SKU belum memiliki versi HPP aktif. Margin dan profit belum dapat dihitung.';

            return new PricingSimulation(
                skuId: $variantId,
                channel: $channel,
                hppVersionId: null,
                hpp: null,
                hppComplete: false,
                simulatedPrice: $simulatedPrice,
                inputMarkupBps: $markupBps,
                profitPerUnit: null,
                marginBps: null,
                floorMarginBps: $floorBps,
                belowFloor: false,
                requiresApproval: false,
                minimumFloorPrice: null,
                warnings: $warnings,
            );
        }

        if (! $hppComplete) {
            $warnings[] = 'Versi HPP aktif berstatus HPP incomplete; margin dan profit bersifat estimasi (BRULE-16).';
        }

        $profit = PricingMath::profitPerUnit($simulatedPrice, $hpp);
        $marginBps = PricingMath::marginBps($simulatedPrice, $hpp);
        $belowFloor = $marginBps < $floorBps;
        $minimumFloorPrice = PricingMath::minimumPriceForFloorBps($hpp, $floorBps);

        if ($belowFloor) {
            $warnings[] = sprintf(
                'Margin %s berada di bawah floor %s (%s). Publikasi harga membutuhkan approval owner (price_below_floor).',
                PricingMath::formatBpsPercent($marginBps),
                $channel->label(),
                PricingMath::formatBpsPercent($floorBps),
            );
        }

        return new PricingSimulation(
            skuId: $variantId,
            channel: $channel,
            hppVersionId: $hppVersionId,
            hpp: $hpp,
            hppComplete: $hppComplete,
            simulatedPrice: $simulatedPrice,
            inputMarkupBps: $markupBps,
            profitPerUnit: $profit,
            marginBps: $marginBps,
            floorMarginBps: $floorBps,
            belowFloor: $belowFloor,
            requiresApproval: $belowFloor,
            minimumFloorPrice: $minimumFloorPrice,
            warnings: $warnings,
        );
    }

    private function resolvePrice(?int $price, ?int $markupBps, ?int $hpp): int
    {
        if ($price !== null && $price > 0) {
            return $price;
        }

        if ($markupBps !== null) {
            if ($hpp === null) {
                throw new InvalidArgumentException('Simulasi berbasis markup memerlukan versi HPP aktif.');
            }

            return max(1, PricingMath::priceFromMarkupBps($hpp, $markupBps));
        }

        throw new InvalidArgumentException('Isi harga jual atau markup bps untuk menjalankan simulasi.');
    }
}
