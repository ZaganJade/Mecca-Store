<?php

namespace App\Modules\Inventory\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Inventory\Domain\StockOpname;
use App\Modules\Inventory\Domain\StockOpnameLine;
use App\Modules\Inventory\Domain\StockOpnameStatus;
use App\Modules\Pricing\Contracts\HppLookup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Membuat draft opname beserta baris hitung fisik. Variance dihitung ulang oleh
 * job (ARC-03) sebelum diajukan; saldo belum berubah di sini (FR-024).
 */
final class CreateStockOpname
{
    public function __construct(
        private readonly HppLookup $hpp,
        private readonly AuditLog $auditLog,
    ) {}

    /**
     * @param  array<int, int>  $counts  product_variant_id => stok fisik hasil hitung
     */
    public function handle(User $actor, array $counts, ?string $notes = null): StockOpname
    {
        if ($counts === []) {
            throw new InvalidArgumentException('Opname harus memiliki minimal satu baris hitung.');
        }

        $variantIds = array_map('intval', array_keys($counts));
        $variantIds = array_values(array_unique($variantIds));

        return DB::transaction(function () use ($actor, $counts, $notes, $variantIds): StockOpname {
            $opname = StockOpname::query()->create([
                'code' => $this->nextCode(),
                'status' => StockOpnameStatus::Draft,
                'notes' => $notes,
                'created_by' => $actor->id,
            ]);

            // HPP dipakai untuk menilai variance; SKU tanpa HPP dinilai 0 (BRULE-16).
            $hpp = $this->hpp->effectiveAt($variantIds, now());

            foreach ($counts as $variantId => $counted) {
                $variantId = (int) $variantId;
                $counted = (int) $counted;

                if ($counted < 0) {
                    throw new InvalidArgumentException('Stok fisik tidak boleh negatif.');
                }

                $system = StockBalance::query()
                    ->where('product_variant_id', $variantId)
                    ->lockForUpdate()
                    ->value('on_hand') ?? 0;

                $variance = $counted - (int) $system;
                $unitHpp = (int) ($hpp[$variantId]['hpp'] ?? 0);

                StockOpnameLine::query()->create([
                    'stock_opname_id' => $opname->id,
                    'product_variant_id' => $variantId,
                    'system_on_hand' => (int) $system,
                    'counted_on_hand' => $counted,
                    'variance' => $variance,
                    'variance_value' => abs($variance) * $unitHpp,
                ]);
            }

            $this->auditLog->record(
                actorId: $actor->id,
                actorRole: $actor->role->value,
                action: 'stock_opname.created',
                objectType: 'stock_opname',
                objectId: (string) $opname->id,
                after: ['code' => $opname->code, 'lines' => count($counts)],
            );

            return $opname->refresh();
        });
    }

    private function nextCode(): string
    {
        $prefix = 'OPN-'.now()->format('Ymd');

        $sequence = StockOpname::query()
            ->where('code', 'like', $prefix.'-%')
            ->lockForUpdate()
            ->count() + 1;

        return $prefix.'-'.Str::padLeft((string) $sequence, 4, '0');
    }
}
