<?php

namespace App\Modules\Pricing\Domain;

/**
 * Hasil publikasi harga: langsung aktif/terjadwal atau menunggu approval owner `price_below_floor`.
 */
final readonly class PublishPriceResult
{
    public function __construct(
        public ?SkuPriceList $published,
        public ?PriceApproval $pendingApproval,
    ) {}

    public function requiresApproval(): bool
    {
        return $this->pendingApproval !== null && $this->published === null;
    }
}
