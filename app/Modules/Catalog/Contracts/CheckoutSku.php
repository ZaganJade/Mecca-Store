<?php

namespace App\Modules\Catalog\Contracts;

final readonly class CheckoutSku
{
    public function __construct(
        public int $id,
        public int $productId,
        public string $sku,
        public string $name,
        public ?string $variantLabel,
        public int $retailPrice,
        public int $weightGram,
        public bool $codEligible,
    ) {}
}
