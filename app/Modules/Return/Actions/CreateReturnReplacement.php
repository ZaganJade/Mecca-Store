<?php

namespace App\Modules\Return\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Return\Domain\ReplacementStatus;
use App\Modules\Return\Domain\ReturnReplacement;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Membuat replacement barang retur (FR-037, BRULE-22).
 *
 * Replacement **selalu** mendapat nomor sendiri dan tidak memakai order/shipment
 * asal, sehingga tidak pernah tertukar dengan dokumen retur atau order asal.
 * Movement penambah stok pengganti dicatat terpisah saat barang dikirim.
 */
final class CreateReturnReplacement
{
    public function __construct(private readonly AuditLog $auditLog) {}

    public function handle(
        User $actor,
        int $returnId,
        string $returnNumber,
        string $originOrderNumber,
        int $productVariantId,
        int $quantity = 1,
        ?string $notes = null,
    ): ReturnReplacement {
        if ($quantity <= 0) {
            throw new DomainException('Jumlah barang pengganti harus lebih dari nol.');
        }

        return DB::transaction(function () use (
            $actor, $returnId, $returnNumber, $originOrderNumber, $productVariantId, $quantity, $notes
        ): ReturnReplacement {
            $replacement = ReturnReplacement::query()->create([
                'replacement_number' => $this->nextNumber(),
                'return_id' => $returnId,
                'return_number' => $returnNumber,
                'origin_order_number' => $originOrderNumber,
                'product_variant_id' => $productVariantId,
                'quantity' => $quantity,
                'status' => ReplacementStatus::Requested,
                'notes' => $notes,
                'created_by' => $actor->id,
            ]);

            $this->auditLog->record(
                actorId: $actor->id,
                actorRole: $actor->role->value,
                action: 'return.replacement_requested',
                objectType: 'return',
                objectId: (string) $returnId,
                after: [
                    'replacement_number' => $replacement->replacement_number,
                    'origin_order_number' => $originOrderNumber,
                    'product_variant_id' => $productVariantId,
                    'quantity' => $quantity,
                ],
                reason: $notes,
            );

            return $replacement;
        });
    }

    private function nextNumber(): string
    {
        $date = now()->format('Ymd');

        // Kunci satu baris yang stabil, termasuk saat belum ada replacement hari ini.
        DB::table('return_replacement_sequences')->insertOrIgnore([
            'date' => $date,
            'last_number' => 0,
        ]);

        $counter = DB::table('return_replacement_sequences')
            ->where('date', $date)
            ->lockForUpdate();
        $sequence = ((int) $counter->value('last_number')) + 1;
        $counter->update(['last_number' => $sequence]);

        return 'RPL-'.$date.'-'.Str::padLeft((string) $sequence, 4, '0');
    }
}
