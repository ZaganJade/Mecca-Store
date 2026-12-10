<?php

namespace App\Modules\Return\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Inventory\Contracts\StockReservations;
use App\Modules\Inventory\Domain\InsufficientStock;
use App\Modules\Order\Contracts\ReplacementOrderPlacement;
use App\Modules\Order\Contracts\ReplacementOrderRequest;
use App\Modules\Order\Contracts\ReturnableOrders;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Return\Domain\ReplacementStatus;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnReplacement;
use App\Modules\Return\Domain\ReturnStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Menyiapkan pengganti nyata: order nol bertanda replacement, reservasi stok,
 * lalu baris replacement dengan nomor sendiri (BRULE-22, FR-037).
 *
 * Order pengganti bukan penjualan; referensi shipment dan movement dilengkapi
 * listener setelah shipment dibuat.
 */
final class PrepareReturnReplacement
{
    public function __construct(
        private readonly ReturnableOrders $orders,
        private readonly ReplacementOrderPlacement $placements,
        private readonly StockReservations $stocks,
        private readonly AuditLog $audit,
    ) {}

    public function handle(User $actor, int $returnId): ReturnCase
    {
        Gate::forUser($actor)->authorize('access-admin');

        return DB::transaction(function () use ($actor, $returnId): ReturnCase {
            $case = ReturnCase::query()->whereKey($returnId)->lockForUpdate()->firstOrFail();
            if ($case->status !== ReturnStatus::Inspected || $case->resolution !== 'replacement') {
                throw ValidationException::withMessages(['replacement' => 'Pengganti hanya dapat disiapkan setelah inspeksi dengan resolusi replacement.']);
            }
            if ($case->replacements()->whereNotIn('status', [ReplacementStatus::Cancelled->value])->exists()) {
                throw ValidationException::withMessages(['replacement' => 'Pengganti untuk retur ini sudah disiapkan.']);
            }
            $source = $this->orders->findById($case->order_id);
            abort_if($source === null, 404);
            $items = $case->items()->get();
            if ($items->isEmpty() || $items->contains(fn ($item): bool => $item->product_variant_id === null)) {
                throw ValidationException::withMessages(['replacement' => 'SKU pengganti tidak tersedia untuk seluruh item retur.']);
            }

            $placed = $this->placements->place(new ReplacementOrderRequest(
                returnNumber: $case->return_number, originOrderNumber: $source->number,
                customerId: $case->customer_id, customerName: $source->customerName,
                customerEmail: $source->customerEmail, customerPhone: $source->customerPhone,
                shippingAddress: $source->shippingAddress,
                lines: array_values($items->map(fn ($item): array => [
                    'variant_id' => (int) $item->product_variant_id, 'sku' => $item->sku,
                    'name' => $item->product_name, 'quantity' => $item->quantity,
                    'unit_price' => intdiv($item->eligible_item_amount, max(1, $item->quantity)),
                ])->all()),
                actorId: $actor->id, reason: 'Pengganti retur '.$case->return_number,
            ));

            // Reservasi teknis agar pengganti tidak oversell. Batas ini hanya
            // pengaman operasional, bukan janji SLA pelanggan.
            $reservations = [];
            foreach ($items as $item) {
                $variant = (int) $item->product_variant_id;
                $reservations[$variant] = ($reservations[$variant] ?? 0) + $item->quantity;
            }
            try {
                $this->stocks->reserveForPaymentMethod($placed->id, $reservations, PaymentMethod::Cod);
            } catch (InsufficientStock) {
                throw ValidationException::withMessages(['replacement' => 'Stok pengganti tidak cukup. Tambah stok sebelum menyiapkan pengganti.']);
            }

            foreach ($items as $item) {
                ReturnReplacement::query()->create([
                    'replacement_number' => $this->nextNumber(),
                    'return_id' => $case->id, 'return_number' => $case->return_number,
                    'origin_order_number' => $source->number,
                    'replacement_order_id' => $placed->id,
                    'replacement_order_number' => $placed->number,
                    'product_variant_id' => $item->product_variant_id, 'quantity' => $item->quantity,
                    'status' => ReplacementStatus::Requested, 'created_by' => $actor->id,
                ]);
            }

            $this->audit->record(
                actorId: $actor->id, actorRole: $actor->role->value, action: 'return.replacement_prepared',
                objectType: 'return', objectId: (string) $case->id,
                after: ['replacement_order_number' => $placed->number, 'origin_order_number' => $source->number],
                reason: 'Order pengganti disiapkan', reference: $case->return_number,
            );

            return $case->refresh();
        }, 3);
    }

    private function nextNumber(): string
    {
        $date = now()->format('Ymd');
        DB::table('return_replacement_sequences')->insertOrIgnore(['date' => $date, 'last_number' => 0]);
        $counter = DB::table('return_replacement_sequences')->where('date', $date)->lockForUpdate();
        $sequence = ((int) $counter->value('last_number')) + 1;
        $counter->update(['last_number' => $sequence]);

        return 'RPL-'.$date.'-'.Str::padLeft((string) $sequence, 4, '0');
    }
}
