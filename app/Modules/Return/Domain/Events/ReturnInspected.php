<?php

namespace App\Modules\Return\Domain\Events;

use App\Modules\Return\Domain\InspectionResult;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Barang retur selesai diinspeksi admin gudang (AD-12, FR-036).
 *
 * Konsumen: Inventory menambah stok hanya bila hasil inspeksi `resellable`
 * (BRULE-21), Notification memberi tahu pelanggan (Story 12.x).
 * Listener wajib idempotent terhadap `eventId`, dan `inspectionId` unik per inspeksi
 * sehingga restock tidak pernah dobel walau event dikirim ulang.
 */
final class ReturnInspected implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly string $eventId,
        public readonly int $inspectionId,
        public readonly int $returnId,
        public readonly string $returnNumber,
        public readonly int $productVariantId,
        public readonly int $quantity,
        public readonly InspectionResult $result,
        public readonly ?string $notes,
        public readonly ?int $inspectorId,
        public readonly CarbonImmutable $occurredAt,
    ) {}

    /**
     * Apakah inspeksi ini boleh menambah saldo stok.
     */
    public function allowsRestock(): bool
    {
        return $this->result->allowsRestock() && $this->quantity > 0;
    }
}
