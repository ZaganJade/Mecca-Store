<?php

namespace App\Modules\Return\Infrastructure;

use App\Modules\Return\Contracts\OpenReturns;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnStatus;

final class EloquentOpenReturns implements OpenReturns
{
    public function existsForOrder(int $orderId): bool
    {
        return ReturnCase::query()->where('order_id', $orderId)
            ->whereNotIn('status', [ReturnStatus::Completed, ReturnStatus::Rejected, ReturnStatus::Cancelled, ReturnStatus::Expired])->exists();
    }
}
