<?php

namespace App\Modules\Inventory\Infrastructure;

use App\Modules\Inventory\Contracts\ReturnRestockReceipt;
use App\Modules\Inventory\Contracts\ReturnRestocks;
use App\Modules\Inventory\Domain\StockMovement;
use App\Modules\Inventory\Domain\StockMovementType;

final class EloquentReturnRestocks implements ReturnRestocks
{
    public function forInspection(int $inspectionId): ?ReturnRestockReceipt
    {
        $movement = StockMovement::query()->where('reference_type', 'return_inspection')
            ->where('reference_id', $inspectionId)->where('type', StockMovementType::Return)->first();

        return $movement === null ? null : new ReturnRestockReceipt($movement->id, $movement->product_variant_id, $movement->quantity);
    }
}
