<?php

namespace App\Modules\Return\Listeners;

use App\Models\User;
use App\Modules\Inventory\Contracts\StockReservations;
use App\Modules\Return\Actions\ApplyReturnTransition;
use App\Modules\Return\Actions\AttachReplacementReferences;
use App\Modules\Return\Domain\ReplacementStatus;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnReplacement;
use App\Modules\Return\Domain\ReturnStatus;
use App\Modules\Return\Domain\ReturnTransition;
use App\Modules\Shipping\Domain\Events\ShipmentCreated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Melengkapi referensi shipment/movement pengganti dan menutup retur
 * setelah paket pengganti benar-benar dibuat (BRULE-22, T-R10).
 */
final class AttachReplacementOnShipment implements ShouldQueue
{
    public int $tries = 3;

    public function __construct(
        private readonly AttachReplacementReferences $references,
        private readonly ApplyReturnTransition $transitions,
        private readonly StockReservations $stockReservations,
    ) {}

    public function handle(ShipmentCreated $event): void
    {
        $replacements = ReturnReplacement::query()->where('replacement_order_id', $event->orderId)->get();
        if ($replacements->isEmpty()) {
            return;
        }
        $case = ReturnCase::query()->findOrFail($replacements->first()->return_id);
        $actor = User::query()->whereKey($case->replacements()->value('created_by'))->first();
        if ($actor === null) {
            return;
        }
        if (! $this->stockReservations->isCommitted($event->orderId)) {
            throw new RuntimeException('Stok replacement belum memiliki movement OUT terkonfirmasi.');
        }
        DB::transaction(function () use ($replacements, $case, $actor, $event): void {
            foreach ($replacements as $replacement) {
                if (! in_array($replacement->status, [ReplacementStatus::Requested, ReplacementStatus::Approved], true)) {
                    continue;
                }
                $this->references->handle($actor, $replacement, [
                    'shipment' => $event->awb, 'movement' => 'order:'.$event->orderId,
                ]);
                if ($replacement->refresh()->status === ReplacementStatus::Requested) {
                    $this->references->transition($actor, $replacement, ReplacementStatus::Approved);
                }
                $this->references->transition($actor, $replacement->refresh(), ReplacementStatus::Shipped);
            }

            $current = ReturnCase::query()->whereKey($case->id)->lockForUpdate()->firstOrFail();
            if ($current->status === ReturnStatus::Inspected
                && $current->replacements()->whereIn('status', [ReplacementStatus::Requested->value, ReplacementStatus::Approved->value])->doesntExist()) {
                $current->forceFill([
                    'resolution_reference' => $event->orderNumber, 'resolution_completed_at' => now(),
                ])->save();
                $this->transitions->handle($current->id, ReturnTransition::Complete, $actor, [
                    'reason' => 'Barang pengganti disiapkan: '.$event->orderNumber,
                ]);
            }
        }, 3);
    }
}
