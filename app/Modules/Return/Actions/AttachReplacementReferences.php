<?php

namespace App\Modules\Return\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Return\Domain\ReplacementStatus;
use App\Modules\Return\Domain\ReturnReplacement;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Menautkan referensi replacement dan memindahkan statusnya (FR-037, BRULE-22).
 *
 * Referensi order pengganti, shipment pengganti, dan movement wajib **berbeda**
 * dari dokumen asal, dan hanya boleh ditautkan sekali.
 */
final class AttachReplacementReferences
{
    public function __construct(private readonly AuditLog $auditLog) {}

    /**
     * @param  array{order?: string|null, shipment?: string|null, movement?: string|null}  $references
     */
    public function handle(User $actor, ReturnReplacement $replacement, array $references): ReturnReplacement
    {
        return DB::transaction(function () use ($actor, $replacement, $references): ReturnReplacement {
            $replacement = ReturnReplacement::query()->lockForUpdate()->findOrFail($replacement->id);

            if (! in_array($replacement->status, [ReplacementStatus::Requested, ReplacementStatus::Approved], true)) {
                throw new DomainException('Referensi replacement tidak bisa diubah setelah dikirim.');
            }

            $order = $references['order'] ?? $replacement->replacement_order_number;
            $shipment = $references['shipment'] ?? $replacement->replacement_shipment_number;
            $movement = $references['movement'] ?? $replacement->movement_reference;

            if ($order !== null && $order === $replacement->origin_order_number) {
                throw new DomainException('Order pengganti tidak boleh sama dengan order asal.');
            }

            $before = [
                'replacement_order_number' => $replacement->replacement_order_number,
                'replacement_shipment_number' => $replacement->replacement_shipment_number,
                'movement_reference' => $replacement->movement_reference,
            ];

            $replacement->forceFill([
                'replacement_order_number' => $order,
                'replacement_shipment_number' => $shipment,
                'movement_reference' => $movement,
            ])->save();

            $this->auditLog->record(
                actorId: $actor->id,
                actorRole: $actor->role->value,
                action: 'return.replacement_references_attached',
                objectType: 'return',
                objectId: (string) $replacement->return_id,
                before: $before,
                after: [
                    'replacement_order_number' => $order,
                    'replacement_shipment_number' => $shipment,
                    'movement_reference' => $movement,
                ],
            );

            return $replacement->refresh();
        });
    }

    /**
     * Memindahkan status replacement sesuai matriks yang diizinkan.
     */
    public function transition(User $actor, ReturnReplacement $replacement, ReplacementStatus $next): ReturnReplacement
    {
        return DB::transaction(function () use ($actor, $replacement, $next): ReturnReplacement {
            $replacement = ReturnReplacement::query()->lockForUpdate()->findOrFail($replacement->id);
            $previous = $replacement->status;

            if (! $previous->canMoveTo($next)) {
                throw new DomainException(
                    "Replacement berstatus {$previous->label()} tidak bisa dipindah ke {$next->label()}."
                );
            }

            // Replacement baru boleh dikirim setelah referensinya lengkap (BRULE-22).
            if ($next === ReplacementStatus::Shipped && ! $replacement->hasCompleteReferences()) {
                throw new DomainException('Lengkapi referensi order, shipment, dan movement sebelum mengirim pengganti.');
            }

            $replacement->forceFill(['status' => $next])->save();

            $this->auditLog->record(
                actorId: $actor->id,
                actorRole: $actor->role->value,
                action: 'return.replacement_'.$next->value,
                objectType: 'return',
                objectId: (string) $replacement->return_id,
                before: ['status' => $previous->value],
                after: ['status' => $next->value],
            );

            return $replacement->refresh();
        });
    }
}
