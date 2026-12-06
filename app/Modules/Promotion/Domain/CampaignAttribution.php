<?php

namespace App\Modules\Promotion\Domain;

final readonly class CampaignAttribution
{
    public function __construct(
        public string $source = 'Direct/Unknown',
        public ?string $medium = null,
        public ?string $campaign = null,
        public ?string $referral = null,
    ) {}

    /** @return array{source: string, medium: string|null, campaign: string|null, referral: string|null} */
    public function toArray(): array
    {
        return [
            'source' => $this->source, 'medium' => $this->medium,
            'campaign' => $this->campaign, 'referral' => $this->referral,
        ];
    }

    public static function clean(mixed $value): ?string
    {
        if (! is_string($value) || mb_strlen($value) > 200) {
            return null;
        }

        $value = trim($value);

        // Hanya identifier campaign, bukan URL, markup, script, atau formula CSV.
        return preg_match('/\A[\pL\pN][\pL\pN ._\/-]{0,99}\z/u', $value) === 1 ? $value : null;
    }
}
