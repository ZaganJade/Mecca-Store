<?php

namespace App\Modules\Catalog\Contracts;

/**
 * Read-only product and category lookups used by Promotion for voucher targets.
 */
interface PromotionTargetCatalog
{
    public function productExists(int $productId): bool;

    public function categoryExists(int $categoryId): bool;

    /**
     * @return list<array{id: int, name: string}>
     */
    public function activeProductOptions(): array;

    /**
     * @return list<array{id: int, name: string}>
     */
    public function activeCategoryOptions(): array;
}
