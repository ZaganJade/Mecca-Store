<?php

namespace App\Modules\Payment\Contracts\Data;

use Carbon\CarbonImmutable;

final readonly class ChargeResult
{
    /**
     * @param  array<string, mixed>|null  $instructions
     */
    public function __construct(
        public string $provider,
        public string $providerRef,
        public ?string $paymentUrl,
        public ?array $instructions,
        public CarbonImmutable $expiresAt,
    ) {}
}
