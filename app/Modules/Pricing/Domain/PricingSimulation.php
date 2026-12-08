<?php

namespace App\Modules\Pricing\Domain;

/**
 * Hasil simulasi pricing dari server (FR-028, FR-030, AD-10).
 */
final readonly class PricingSimulation
{
    /**
     * @param  list<string>  $warnings
     */
    public function __construct(
        public int $skuId,
        public PriceChannel $channel,
        public ?int $hppVersionId,
        public ?int $hpp,
        public bool $hppComplete,
        public int $simulatedPrice,
        public ?int $inputMarkupBps,
        public ?int $profitPerUnit,
        public ?int $marginBps,
        public int $floorMarginBps,
        public bool $belowFloor,
        public bool $requiresApproval,
        public ?int $minimumFloorPrice,
        public array $warnings,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'sku_id' => $this->skuId,
            'channel' => $this->channel->value,
            'channel_label' => $this->channel->label(),
            'hpp_version_id' => $this->hppVersionId,
            'hpp' => $this->hpp,
            'hpp_complete' => $this->hppComplete,
            'simulated_price' => $this->simulatedPrice,
            'input_markup_bps' => $this->inputMarkupBps,
            'profit_per_unit' => $this->profitPerUnit,
            'margin_bps' => $this->marginBps,
            'margin_percent' => $this->marginBps !== null ? PricingMath::formatBpsPercent($this->marginBps) : null,
            'floor_margin_bps' => $this->floorMarginBps,
            'floor_margin_percent' => PricingMath::formatBpsPercent($this->floorMarginBps),
            'below_floor' => $this->belowFloor,
            'requires_approval' => $this->requiresApproval,
            'minimum_floor_price' => $this->minimumFloorPrice,
            'warnings' => $this->warnings,
        ];
    }
}
