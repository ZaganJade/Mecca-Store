<?php

namespace App\Modules\Inventory\Domain\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** SKU baru masuk daftar stok menipis pada scan ini (FR-025); konsumen: Notification (admin). */
final class StockLow implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /**
     * @param  list<array{sku: string, product_name: string, available: int, threshold: int}>  $items
     */
    public function __construct(
        public readonly string $eventId,
        public readonly array $items,
        public readonly CarbonImmutable $occurredAt,
    ) {}
}
