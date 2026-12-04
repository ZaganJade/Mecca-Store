<?php

namespace App\Modules\Inventory\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Inventory\Domain\Exceptions\StockOpnameViolation;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Inventory\Domain\StockMovementType;
use App\Modules\Inventory\Domain\StockOpname;
use App\Modules\Inventory\Domain\StockOpnameLine;
use App\Modules\Inventory\Domain\StockOpnameStatus;
use Illuminate\Support\Facades\DB;

/**
 * Owner memutuskan opname (AKS-03, FR-024, BRULE-23). Hanya `applied` yang
 * membuat movement ADJUST; `rejected` dan `cancelled` tidak menyentuh saldo.
 */
final class DecideStockOpname
{
    public function __construct(
        private readonly RecordStockMovement $recordMovement,
        private readonly AuditLog $auditLog,
    ) {}

    public function approve(StockOpname $opname, User $owner, ?string $reason = null): StockOpname
    {
        return $this->decide($opname, $owner, StockOpnameStatus::Applied, $reason);
    }

    public function reject(StockOpname $opname, User $owner, string $reason): StockOpname
    {
        return $this->decide($opname, $owner, StockOpnameStatus::Rejected, $reason);
    }

    public function cancel(StockOpname $opname, User $actor, string $reason): StockOpname
    {
        return $this->decide($opname, $actor, StockOpnameStatus::Cancelled, $reason, requireOwner: false);
    }

    private function decide(
        StockOpname $opname,
        User $actor,
        StockOpnameStatus $next,
        ?string $reason,
        bool $requireOwner = true,
    ): StockOpname {
        if ($requireOwner && $actor->role !== UserRole::Owner) {
            throw new StockOpnameViolation('Hanya owner yang boleh memutuskan opname.');
        }

        $reason = $reason !== null ? trim($reason) : null;

        if ($next !== StockOpnameStatus::Applied && ($reason === null || $reason === '')) {
            throw StockOpnameViolation::reasonRequired();
        }

        return DB::transaction(function () use ($opname, $actor, $next, $reason): StockOpname {
            // Kunci baris dokumen; movement per baris memakai lock saldo masing-masing.
            $opname = StockOpname::query()->lockForUpdate()->findOrFail($opname->id);
            $before = ['status' => $opname->status->value];

            if ($opname->status->isFinal()) {
                throw StockOpnameViolation::alreadyDecided();
            }

            if (! $opname->status->canMoveTo($next)) {
                throw StockOpnameViolation::transition($opname->status, $next);
            }

            if ($next === StockOpnameStatus::Applied) {
                if ($opname->variance_computed_at === null) {
                    throw StockOpnameViolation::varianceNotReady();
                }

                // Recheck locked stock balances against the variance snapshot.
                $lines = $opname->lines()->orderBy('product_variant_id')->get();
                foreach ($lines as $line) {
                    $current = StockBalance::query()
                        ->where('product_variant_id', $line->product_variant_id)
                        ->lockForUpdate()
                        ->first();

                    $currentOnHand = $current === null ? 0 : (int) $current->on_hand;
                    if ($currentOnHand !== (int) $line->system_on_hand) {
                        throw StockOpnameViolation::staleBalance();
                    }
                }

                /** @var StockOpnameLine $line */
                foreach ($lines as $line) {
                    if ($line->variance === 0) {
                        continue;
                    }

                    $this->recordMovement->handle(
                        variantId: $line->product_variant_id,
                        type: StockMovementType::Adjust,
                        quantity: $line->variance,
                        actorId: $actor->id,
                        reason: $reason ?? 'Penyesuaian stock opname '.$opname->code,
                        referenceType: 'stock_opname',
                        referenceId: $opname->id,
                    );
                }
            }

            $opname->forceFill([
                'status' => $next,
                'decided_by' => $actor->id,
                'decision_reason' => $reason,
                'decided_at' => now(),
                'applied_at' => $next === StockOpnameStatus::Applied ? now() : null,
            ])->save();

            $this->auditLog->record(
                actorId: $actor->id,
                actorRole: $actor->role->value,
                action: 'stock_opname.'.$next->value,
                objectType: 'stock_opname',
                objectId: (string) $opname->id,
                before: $before,
                after: ['status' => $next->value],
                reason: $reason,
            );

            return $opname->refresh();
        });
    }
}
