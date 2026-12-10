<?php

namespace App\Modules\Return\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Return\Domain\Events\ReturnInspected;
use App\Modules\Return\Domain\InspectionResult;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnInspection;
use App\Modules\Return\Domain\ReturnStatus;
use App\Modules\Return\Domain\ReturnTransition;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Admin gudang mencatat hasil inspeksi barang retur (FR-036, BRULE-21).
 *
 * Inspeksi hanya menentukan layak/tidak. Penambahan stok terjadi lewat listener
 * Inventory yang mendengar `ReturnInspected` (AD-12), jadi barang tidak layak tidak
 * pernah menyentuh saldo. `inspectionId` menjadi kunci idempotensi restock (DAT-27).
 */
final class InspectReturnedItem
{
    public function __construct(private readonly AuditLog $auditLog, private readonly ApplyReturnTransition $transitions) {}

    public function handle(
        User $inspector,
        int $returnId,
        string $returnNumber,
        int $productVariantId,
        int $quantity,
        InspectionResult $result,
        ?string $notes = null,
        ?int $returnItemId = null,
    ): ReturnInspected {
        Gate::forUser($inspector)->authorize('access-admin');
        if ($quantity <= 0) {
            throw new DomainException('Jumlah barang yang diinspeksi harus lebih dari nol.');
        }

        return DB::transaction(function () use (
            $inspector, $returnId, $returnNumber, $productVariantId, $quantity, $result, $notes, $returnItemId
        ): ReturnInspected {
            $case = ReturnCase::query()->whereKey($returnId)->lockForUpdate()->firstOrFail();
            abort_unless($case->return_number === $returnNumber, 404);
            validator(['notes' => $notes], ['notes' => ['nullable', 'string', 'max:500']])->validate();
            $items = $case->items()->where('product_variant_id', $productVariantId)
                ->when($returnItemId !== null, fn ($query) => $query->whereKey($returnItemId))->get();
            if ($items->count() !== 1 || $items->first()->quantity !== $quantity) {
                throw ValidationException::withMessages(['inspection' => 'Item dan jumlah inspeksi harus sesuai satu baris pengajuan retur.']);
            }
            $item = $items->sole();
            $existing = ReturnInspection::query()->where('return_item_id', $item->id)->first();
            if ($existing !== null) {
                if ($existing->result !== $result || $existing->quantity !== $quantity || $existing->notes !== $notes) {
                    throw ValidationException::withMessages(['inspection' => 'Hasil inspeksi sudah dicatat dan tidak boleh ditimpa.']);
                }
                $event = $this->eventFor($existing);
                event($event);

                return $event;
            }
            if ($case->status !== ReturnStatus::Received || $case->requires_physical_return !== true
                || ! in_array($case->resolution, ['refund', 'replacement'], true)) {
                throw ValidationException::withMessages(['inspection' => 'Inspeksi hanya tersedia setelah retur fisik diterima dan resolusi dipilih.']);
            }
            $inspection = ReturnInspection::query()->create([
                'return_id' => $returnId,
                'return_item_id' => $item->id,
                'event_id' => (string) Str::ulid(),
                'return_number' => $case->return_number,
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

            if ($case->inspections()->count() === $case->items()->count()) {
                $case->forceFill([
                    'inspection_result' => $case->inspections()->where('result', InspectionResult::TidakLayak)->exists()
                        ? InspectionResult::TidakLayak->value : InspectionResult::Layak->value,
                    'restock_decision' => $case->inspections()->where('result', InspectionResult::Layak)->exists() ? 'restocked' : 'not_restocked',
                ])->save();
                $this->transitions->handle($case->id, ReturnTransition::Inspect, $inspector, ['reason' => $notes]);
            }
            $event = $this->eventFor($inspection);
            event($event);

            return $event;
        }, 3);
    }

    private function eventFor(ReturnInspection $inspection): ReturnInspected
    {
        if ($inspection->event_id === null) {
            throw ValidationException::withMessages(['inspection' => 'Inspeksi lama belum memiliki referensi event yang valid.']);
        }

        return new ReturnInspected(
            eventId: $inspection->event_id, inspectionId: $inspection->id,
            returnId: $inspection->return_id, returnNumber: $inspection->return_number,
            productVariantId: $inspection->product_variant_id, quantity: $inspection->quantity,
            result: $inspection->result, notes: $inspection->notes,
            inspectorId: $inspection->inspector_id, occurredAt: CarbonImmutable::instance($inspection->created_at),
        );
    }
}
