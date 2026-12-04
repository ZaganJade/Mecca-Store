<?php

namespace App\Modules\Inventory\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Inventory\Domain\Exceptions\StockOpnameViolation;
use App\Modules\Inventory\Domain\StockOpname;
use App\Modules\Inventory\Domain\StockOpnameStatus;
use App\Modules\Inventory\Jobs\RecomputeStockOpnameVariance;
use Illuminate\Support\Facades\DB;

/**
 * Admin mengajukan opname: variance dihitung ulang oleh job (ARC-03) lalu status
 * menjadi `submitted`/`pending_approval`. Tidak ada mutasi saldo di langkah ini.
 */
final class SubmitStockOpname
{
    public function __construct(private readonly AuditLog $auditLog) {}

    public function handle(StockOpname $opname, User $actor): StockOpname
    {
        $opname = DB::transaction(function () use ($opname, $actor): StockOpname {
            $opname = StockOpname::query()->lockForUpdate()->findOrFail($opname->id);

            if (! $opname->status->canMoveTo(StockOpnameStatus::Submitted)) {
                throw StockOpnameViolation::transition($opname->status, StockOpnameStatus::Submitted);
            }

            if ($opname->lines()->count() === 0) {
                throw StockOpnameViolation::noLines();
            }

            $beforeStatus = $opname->status->value;
            $opname->forceFill([
                'status' => StockOpnameStatus::Submitted,
                'submitted_at' => now(),
                'variance_computed_at' => null,
            ])->save();

            $this->auditLog->record(
                actorId: $actor->id,
                actorRole: $actor->role->value,
                action: 'stock_opname.submitted',
                objectType: 'stock_opname',
                objectId: (string) $opname->id,
                before: ['status' => $beforeStatus],
                after: ['status' => StockOpnameStatus::Submitted->value],
            );

            return $opname;
        });

        // Job dijalankan setelah transaksi supaya variance melihat saldo terbaru.
        RecomputeStockOpnameVariance::dispatch($opname->id);

        return $opname->refresh();
    }
}
