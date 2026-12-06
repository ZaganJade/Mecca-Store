<?php

namespace App\Modules\Pricing\Contracts;

final readonly class CartPriceQuote
{
    /** @param list<array<string, mixed>> $lines */
    public function __construct(public array $lines, public int $subtotal, public int $weightGram, public bool $agentPrices) {}
}
