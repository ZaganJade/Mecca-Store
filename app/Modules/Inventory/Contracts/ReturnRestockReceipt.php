<?php

namespace App\Modules\Inventory\Contracts;

final readonly class ReturnRestockReceipt
{
    public function __construct(
        public int $movementId,
        public int $productVariantId,
        public int $quantity,
    ) {}
}
