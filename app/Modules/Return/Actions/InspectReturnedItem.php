<?php

namespace App\Modules\Return\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Return\Domain\Events\ReturnInspected;
use App\Modules\Return\Domain\InspectionResult;
use App\Modules\Return\Domain\ReturnInspection;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Admin gudang mencatat hasil inspeksi barang retur (FR-036, BRULE-21).
 *
 * Inspeksi hanya menentukan layak/tidak. Penambahan stok terjadi lewat listener
 * Inventory yang mendengar `ReturnInspected` (AD-12), jadi barang tidak layak tidak
 * pernah menyentuh saldo. `inspectionId` menjadi kunci idempotensi restock (DAT-27).
 */
final class InspectReturnedItem
{
    public function __construct(private readonly AuditLog $auditLog) {}

    public function handle(
        User $inspector,
        int $returnId,
        string $returnNumber,
        int $productVariantId,
        int $quantity,
        InspectionResult $result,
        ?string $notes = null,
    ): ReturnInspected {
        if ($quantity <= 0) {
            throw new DomainException('Jumlah barang yang diinspeksi harus lebih dari nol.');
        }

        return DB::transaction(function () use (
            $inspector, $returnId, $returnNumber, $productVariantId, $quantity, $result, $notes
        ): ReturnInspected {
            $inspection = ReturnInspection::query()->create([
                'return_id' => $returnId,
                'return_number' => $returnNumber,
                'product_variant_id' => $productVariantId,
                'quantity' => $quantity,
                'result' => $result,
                'notes' => $notes,
                'inspector_id' => $inspector->id,
            ]);

            $this->auditLog->record(
                actorId: $inspector->id,
                actorRole: $inspector->role->value,
                action: 'return.inspected',
                objectType: 'return',
                objectId: (string) $returnId,
                after: [
                    'inspection_id' => $inspection->id,
                    'result' => $result->value,
                    'quantity' => $quantity,
                    'product_variant_id' => $productVariantId,
                ],
                reason: $notes,
            );

            return new ReturnInspected(
                eventId: (string) Str::ulid(),
                inspectionId: $inspection->id,
                returnId: $returnId,
                returnNumber: $returnNumber,
                productVariantId: $productVariantId,
                quantity: $quantity,
                result: $result,
                notes: $notes,
                inspectorId: $inspector->id,
                occurredAt: CarbonImmutable::now(),
            );
        });
    }
}
