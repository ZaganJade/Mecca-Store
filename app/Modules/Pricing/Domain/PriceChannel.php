<?php

namespace App\Modules\Pricing\Domain;

/**
 * Kanal harga yang tunduk pada kebijakan floor margin PRD §12A (FR-028, FR-029, FR-030).
 */
enum PriceChannel: string
{
    case Retail = 'retail';
    case Agent = 'agent';

    public function floorSettingKey(): string
    {
        return match ($this) {
            self::Retail => 'pricing.floor_margin_retail_bps',
            self::Agent => 'pricing.floor_margin_agent_bps',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Retail => 'Retail',
            self::Agent => 'Agen',
        };
    }
}
