<?php

namespace App\Modules\Return\Contracts;

interface ReturnInspectionFacts
{
    /** Dipanggil di dalam transaksi Inventory; lock fakta owner untuk serialisasi retry. */
    public function lockedForRestock(int $inspectionId): ?ReturnInspectionSnapshot;
}
