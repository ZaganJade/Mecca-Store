<?php

namespace App\Modules\Return\Contracts;

final readonly class ReturnInspectionSnapshot
{
    public function __construct(
        public int $id,
        public string $eventId,
        public string $returnNumber,
        public int $productVariantId,
        public int $quantity,
        public bool $allowsRestock,
        public ?int $inspectorId,
    ) {}
}
