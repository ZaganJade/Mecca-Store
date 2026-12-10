<?php

namespace App\Modules\Inventory\Listeners;

use App\Modules\Inventory\Actions\RecordStockMovement;
use App\Modules\Inventory\Domain\StockMovement;
use App\Modules\Inventory\Domain\StockMovementType;
use App\Modules\Return\Contracts\ReturnInspectionFacts;
use App\Modules\Return\Domain\Events\ReturnInspected;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;

/**
 * Menambah stok dari barang retur yang **lolos inspeksi** (BRULE-21, FR-036).
 *
 * Barang yang tidak layak tidak menyentuh saldo sama sekali. Listener idempoten
 * lewat `reference_type = return_inspection` + `reference_id = inspectionId`, jadi
 * event yang terkirim dua kali tetap hanya menghasilkan satu movement RETURN.
 */
final class RestockInspectedReturn implements ShouldQueue
{
    public int $tries = 3;

    public function __construct(private readonly RecordStockMovement $movements, private readonly ReturnInspectionFacts $facts) {}

    public function handle(ReturnInspected $event): void
    {
        // Serialize retries for one inspection on its persistent row.
        // Checking for an existing movement outside this transaction permits two
        // workers to both see none and post duplicate RETURN movements.
        DB::transaction(function () use ($event): void {
            $inspection = $this->facts->lockedForRestock($event->inspectionId);

            // Trust the persisted inspection, not the replayed event payload.
            if ($inspection === null || ! $inspection->allowsRestock) {
                return;
            }

            $alreadyRestocked = StockMovement::query()
                ->where('reference_type', 'return_inspection')
                ->where('reference_id', $inspection->id)
                ->lockForUpdate()
                ->exists();

            if ($alreadyRestocked) {
                return;
            }

            $this->movements->handle(
                variantId: $inspection->productVariantId,
                type: StockMovementType::Return,
                quantity: $inspection->quantity,
                actorId: $inspection->inspectorId,
                reason: "Restock retur {$inspection->returnNumber}",
                referenceType: 'return_inspection',
                referenceId: $inspection->id,
            );
        }, 3);
    }
}
