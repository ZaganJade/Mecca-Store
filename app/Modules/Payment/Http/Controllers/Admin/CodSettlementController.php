<?php

namespace App\Modules\Payment\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Identity\Infrastructure\IdentityGates;
use App\Modules\Payment\Actions\MarkCodCollected;
use App\Modules\Payment\Actions\MarkCodDeliveryFailed;
use App\Modules\Payment\Actions\ReconcileCodDiscrepancy;
use App\Modules\Payment\Actions\RecordCodSettlement;
use App\Modules\Payment\Domain\CodSettlement;
use App\Modules\Payment\Domain\CodSettlementStatus;
use App\Modules\Payment\Domain\Exceptions\InvalidCodSettlementTransition;
use App\Modules\Payment\Http\Resources\CodSettlementResource;
use BackedEnum;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class CodSettlementController extends Controller
{
    public function index(Request $request, Settings $settings): Response
    {
        $statusFilter = $request->string('status')->toString();

        $query = CodSettlement::query()
            ->with(['payment', 'order'])
            ->latest('id');

        if ($statusFilter !== '' && CodSettlementStatus::tryFrom($statusFilter) !== null) {
            $query->where('status', $statusFilter);
        }

        $settlements = $query->paginate(15)->withQueryString();
        $tolerance = max(0, (int) ($settings->get('cod.settlement_tolerance', 0) ?? 0));

        return Inertia::render('admin/payment/cod-settlements', [
            'settlements' => CodSettlementResource::collection($settlements)->resolve($request),
            'pagination' => [
                'page' => $settlements->currentPage(),
                'last_page' => $settlements->lastPage(),
                'previous_url' => $settlements->previousPageUrl(),
                'next_url' => $settlements->nextPageUrl(),
            ],
            'canReconcile' => $request->user()?->can(IdentityGates::OWNER_ONLY) === true,
            'filters' => [
                'status' => $statusFilter,
            ],
            'settlementTolerance' => $tolerance,
            'summary' => [
                'awaiting_collection' => CodSettlement::query()->where('status', CodSettlementStatus::AwaitingCollection)->count(),
                'collected' => CodSettlement::query()->where('status', CodSettlementStatus::Collected)->count(),
                'discrepancy' => CodSettlement::query()->where('status', CodSettlementStatus::Discrepancy)->count(),
                'settled' => CodSettlement::query()->where('status', CodSettlementStatus::Settled)->count(),
            ],
        ]);
    }

    public function collect(Request $request, CodSettlement $codSettlement, MarkCodCollected $action): RedirectResponse
    {
        /** @var array{collected_amount: int} $validated */
        $validated = $request->validate([
            'collected_amount' => ['required', 'integer', 'min:0'],
        ]);

        try {
            $action->handle(
                codSettlementId: $codSettlement->id,
                collectedAmount: (int) $validated['collected_amount'],
                actorId: $request->user()?->id,
                actorRole: $this->resolveActorRole($request),
                ipAddress: $request->ip(),
            );
        } catch (InvalidCodSettlementTransition $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', 'Status COD diperbarui menjadi collected.');
    }

    public function fail(Request $request, CodSettlement $codSettlement, MarkCodDeliveryFailed $action): RedirectResponse
    {
        /** @var array{reason: string} $validated */
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $action->handle(
                codSettlementId: $codSettlement->id,
                reason: $validated['reason'],
                actorId: $request->user()?->id,
                actorRole: $this->resolveActorRole($request),
                ipAddress: $request->ip(),
            );
        } catch (InvalidCodSettlementTransition $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', 'COD ditandai gagal (delivery failed / RTS).');
    }

    public function settle(Request $request, CodSettlement $codSettlement, RecordCodSettlement $action): RedirectResponse
    {
        /** @var array{received_amount: int, remitted: bool, settlement_reference?: string|null, reason?: string|null} $validated */
        $validated = $request->validate([
            'received_amount' => ['required', 'integer', 'min:0'],
            'remitted' => ['required', 'boolean'],
            'settlement_reference' => ['nullable', 'string', 'max:150'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $action->handle(
                codSettlementId: $codSettlement->id,
                receivedAmount: (int) $validated['received_amount'],
                remitted: (bool) $validated['remitted'],
                settlementReference: $validated['settlement_reference'] ?? null,
                reason: $validated['reason'] ?? null,
                actorId: $request->user()?->id,
                actorRole: $this->resolveActorRole($request),
                ipAddress: $request->ip(),
            );
        } catch (InvalidCodSettlementTransition $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        $message = $updated->status === CodSettlementStatus::Settled
            ? 'Setoran COD diterima dan pembayaran ditandai paid.'
            : 'Selisih/belum disetor tercatat sebagai discrepancy dan masuk antrean rekonsiliasi.';

        return back()->with('success', $message);
    }

    public function reconcile(Request $request, CodSettlement $codSettlement, ReconcileCodDiscrepancy $action): RedirectResponse
    {
        /** @var array{reconciled_amount: int, reconciliation_notes: string, settlement_reference?: string|null} $validated */
        $validated = $request->validate([
            'reconciled_amount' => ['required', 'integer', 'min:0'],
            'remitted' => ['accepted'],
            'reconciliation_notes' => ['required', 'string', 'max:1000'],
            'settlement_reference' => ['nullable', 'string', 'max:150'],
        ]);

        try {
            $action->handle(
                codSettlementId: $codSettlement->id,
                reconciledAmount: (int) $validated['reconciled_amount'],
                reconciliationNotes: $validated['reconciliation_notes'],
                fundsConfirmed: true,
                settlementReference: $validated['settlement_reference'] ?? null,
                actorId: $request->user()?->id,
                actorRole: $this->resolveActorRole($request),
                ipAddress: $request->ip(),
            );
        } catch (InvalidCodSettlementTransition $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', 'Discrepancy COD berhasil direkonsiliasi dan pembayaran ditandai paid.');
    }

    private function resolveActorRole(Request $request): string
    {
        $role = $request->user()?->getAttribute('role');

        if ($role instanceof BackedEnum) {
            return (string) $role->value;
        }

        return is_string($role) && $role !== '' ? $role : 'admin';
    }
}
