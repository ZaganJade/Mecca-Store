<?php

namespace App\Modules\Return\Listeners;

use App\Models\User;
use App\Modules\Return\Actions\ApplyReturnTransition;
use App\Modules\Return\Actions\AttachReplacementReferences;
use App\Modules\Return\Domain\ReplacementStatus;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnReplacement;
use App\Modules\Return\Domain\ReturnStatus;
use App\Modules\Return\Domain\ReturnTransition;
use App\Modules\Shipping\Domain\Events\ShipmentCreated;
use Illuminate\Support\Facades\DB;

/**
 * Melengkapi referensi shipment/movement pengganti dan menutup retur
 * setelah paket pengganti benar-benar dibuat (BRULE-22, T-R10).
 */
final class AttachReplacementOnShipment
{
    public function __construct(
        private readonly AttachReplacementReferences $references,
        private readonly ApplyReturnTransition $transitions,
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
                && $current->replacements()->whereNotIn('status', [ReplacementStatus::Shipped->value, ReplacementStatus::Completed->value])->doesntExist()) {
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
