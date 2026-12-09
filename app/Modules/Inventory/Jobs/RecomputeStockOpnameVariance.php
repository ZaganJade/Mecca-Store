<?php

namespace App\Modules\Inventory\Jobs;

use App\Modules\Administration\Contracts\JobFailureReference;
use App\Modules\Inventory\Domain\OpnameApprovalPolicy;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Inventory\Domain\StockOpname;
use App\Modules\Inventory\Domain\StockOpnameStatus;
use App\Modules\Pricing\Contracts\HppLookup;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Menghitung ulang variance opname terhadap saldo terkini (ARC-03, FR-024).
 * Job ini tidak mengubah saldo; ia hanya menyiapkan dokumen untuk diputuskan.
 */
final class RecomputeStockOpnameVariance implements JobFailureReference, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $opnameId) {}

    public function failureReference(): array
    {
        return ['type' => 'stock_opname', 'id' => $this->opnameId];
    }

    public function handle(HppLookup $hpp, OpnameApprovalPolicy $policy): void
    {
        DB::transaction(function () use ($hpp, $policy): void {
            $opname = StockOpname::query()->lockForUpdate()->find($this->opnameId);

            if ($opname === null || $opname->status !== StockOpnameStatus::Submitted) {
                return;
            }

            $lines = $opname->lines()->get();

            if ($lines->isEmpty()) {
                return;
            }

            $variantIds = array_values($lines->pluck('product_variant_id')->map(fn ($id): int => (int) $id)->all());
            $hppValues = $hpp->effectiveAt($variantIds, now());

            foreach ($lines as $line) {
                $system = (int) (StockBalance::query()
                    ->where('product_variant_id', $line->product_variant_id)
                    ->lockForUpdate()
                    ->value('on_hand') ?? 0);

                $variance = $line->counted_on_hand - $system;
                $unitHpp = (int) ($hppValues[$line->product_variant_id]['hpp'] ?? 0);

                $line->forceFill([
                    'system_on_hand' => $system,
                    'variance' => $variance,
                    'variance_value' => abs($variance) * $unitHpp,
                ])->save();
            }

            // Ambang approval menentukan status berikutnya (BRULE-23).
            $requires = $policy->requiresApproval($opname->lines()->get());
            $next = $requires ? StockOpnameStatus::PendingApproval : StockOpnameStatus::Submitted;

            $opname->forceFill([
                'status' => $next,
                'variance_computed_at' => now(),
            ])->save();
        });
    }
}
