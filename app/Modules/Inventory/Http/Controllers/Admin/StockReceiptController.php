<?php

namespace App\Modules\Inventory\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Inventory\Actions\RecordStockMovement;
use App\Modules\Inventory\Domain\StockMovementType;
use BackedEnum;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Penerimaan barang ke gudang: movement IN dengan nomor dokumen, aktor, dan reason
 * (FR-023, UC-011 langkah 2, BRULE-26). Pengurangan/penyesuaian tetap lewat opname (AKS-03).
 */
class StockReceiptController extends Controller
{
    public function store(Request $request, RecordStockMovement $movements, AuditLog $auditLog): RedirectResponse
    {
        /** @var array{product_variant_id: int|string, quantity: int|string, document_ref: string, note?: string|null} $data */
        $data = $request->validate([
            'product_variant_id' => ['required', 'integer', Rule::exists('product_variants', 'id')],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'document_ref' => ['required', 'string', 'max:64'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $reason = 'Penerimaan barang · '.trim($data['document_ref']);
        if (filled($data['note'] ?? null)) {
            $reason .= ' · '.trim((string) $data['note']);
        }

        try {
            $movement = $movements->handle(
                variantId: (int) $data['product_variant_id'],
                type: StockMovementType::In,
                quantity: (int) $data['quantity'],
                actorId: $request->user()?->id,
                reason: $reason,
                referenceType: 'stock_receipt',
            );
        } catch (DomainException $e) {
            return back()->withErrors(['quantity' => $e->getMessage()]);
        }

        $role = $request->user()?->getAttribute('role');
        $auditLog->record(
            actorId: $request->user()?->id,
            actorRole: $role instanceof BackedEnum ? (string) $role->value : null,
            action: 'inventory.stock_received',
            objectType: 'stock_movement',
            objectId: (string) $movement->id,
            after: [
                'product_variant_id' => (int) $data['product_variant_id'],
                'quantity' => (int) $data['quantity'],
                'document_ref' => trim($data['document_ref']),
                'available_after' => $movement->balance_after,
            ],
            ipAddress: $request->ip(),
        );

        return back()->with('success', 'Penerimaan barang dicatat.');
    }
}
