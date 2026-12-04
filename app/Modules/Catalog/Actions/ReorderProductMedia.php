<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Domain\ProductMedia;
use Illuminate\Support\Facades\DB;

final class ReorderProductMedia
{
    /**
     * @param  array<int, int|string>  $ids
     */
    public function handle(int $productId, array $ids): void
    {
        DB::transaction(function () use ($productId, $ids): void {
            foreach (array_values($ids) as $position => $id) {
                ProductMedia::query()
                    ->where('product_id', $productId)
                    ->whereKey($id)
                    ->update(['sort_order' => $position]);
            }
        });
    }
}
