<?php

namespace App\Modules\Analytics\Domain;

final readonly class KpiSnapshot
{
    /**
     * @param  list<array{sku: string, product_name: string, quantity: int, revenue: int}>  $topProducts
     * @param  list<array{source: string, orders: int, revenue: int}>  $campaignSources
     */
    public function __construct(
        public int $revenue,
        public int $shippingRevenue,
        public int $orderCount,
        public int $averageOrderValue,
        public int $hppTotal,
        public int $contributionProfit,
        public bool $profitComplete,
        public int $lowStockSkus,
        public int $outOfStockSkus,
        public ?int $returns,
        public array $topProducts,
        public array $campaignSources,
    ) {}
}
