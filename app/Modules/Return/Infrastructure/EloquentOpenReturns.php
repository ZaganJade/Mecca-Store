<?php

namespace App\Modules\Return\Infrastructure;

use App\Modules\Return\Contracts\OpenReturns;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnStatus;

final class EloquentOpenReturns implements OpenReturns
{
    private const FINAL = [ReturnStatus::Completed, ReturnStatus::Rejected, ReturnStatus::Cancelled, ReturnStatus::Expired];

    public function existsForOrder(int $orderId): bool
    {
        return ReturnCase::query()->where('order_id', $orderId)->whereNotIn('status', self::FINAL)->exists();
    }

    public function summaryForCustomer(int $customerId): array
    {
        return [
            'total' => ReturnCase::query()->where('customer_id', $customerId)->count(),
            'open' => ReturnCase::query()->where('customer_id', $customerId)->whereNotIn('status', self::FINAL)->count(),
        ];
    }
}
