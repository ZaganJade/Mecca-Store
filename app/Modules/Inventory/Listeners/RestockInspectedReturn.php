<?php

namespace App\Modules\Inventory\Listeners;

use App\Modules\Inventory\Actions\RecordStockMovement;
use App\Modules\Inventory\Domain\StockMovement;
use App\Modules\Inventory\Domain\StockMovementType;
use App\Modules\Return\Domain\Events\ReturnInspected;
use Illuminate\Contracts\Queue\ShouldQueue;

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

    public function __construct(private readonly RecordStockMovement $movements) {}

    public function handle(ReturnInspected $event): void
    {
        if (! $event->allowsRestock()) {
            return;
        }

        $alreadyRestocked = StockMovement::query()
            ->where('reference_type', 'return_inspection')
            ->where('reference_id', $event->inspectionId)
            ->exists();

        if ($alreadyRestocked) {
            return;
        }

        $this->movements->handle(
            variantId: $event->productVariantId,
            type: StockMovementType::Return,
            quantity: $event->quantity,
            actorId: $event->inspectorId,
            reason: "Restock retur {$event->returnNumber}",
            referenceType: 'return_inspection',
            referenceId: $event->inspectionId,
        );
    }
}
