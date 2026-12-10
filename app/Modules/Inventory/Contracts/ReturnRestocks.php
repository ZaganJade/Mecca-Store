<?php

namespace App\Modules\Inventory\Contracts;

interface ReturnRestocks
{
    public function forInspection(int $inspectionId): ?ReturnRestockReceipt;
}
