<?php

namespace App\Modules\Return\Infrastructure;

use App\Modules\Return\Contracts\ReturnInspectionFacts;
use App\Modules\Return\Contracts\ReturnInspectionSnapshot;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnInspection;
use App\Modules\Return\Domain\ReturnItem;
use App\Modules\Return\Domain\ReturnStatus;
use Illuminate\Support\Facades\DB;
use LogicException;

final class EloquentReturnInspectionFacts implements ReturnInspectionFacts
{
    public function lockedForRestock(int $inspectionId): ?ReturnInspectionSnapshot
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Fakta restock harus dibaca di dalam transaksi.');
        }
        $inspection = ReturnInspection::query()->whereKey($inspectionId)->lockForUpdate()->first();
        if ($inspection === null || $inspection->event_id === null || $inspection->return_item_id === null) {
            return null;
        }
        $item = ReturnItem::query()->whereKey($inspection->return_item_id)->where('return_id', $inspection->return_id)->first();
        $case = ReturnCase::query()->whereKey($inspection->return_id)->first();
        if ($item === null || $case === null || $case->requires_physical_return !== true
            || ! in_array($case->status, [ReturnStatus::Received, ReturnStatus::Inspected, ReturnStatus::Completed], true)
            || $item->product_variant_id !== $inspection->product_variant_id || $item->quantity !== $inspection->quantity) {
            return null;
        }

        return new ReturnInspectionSnapshot(
            $inspection->id, $inspection->event_id, $case->return_number,
            $inspection->product_variant_id, $inspection->quantity, $inspection->allowsRestock(), $inspection->inspector_id,
        );
    }
}
