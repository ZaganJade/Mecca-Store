<?php

namespace App\Modules\Customer\Domain;

use Illuminate\Support\Facades\DB;

/**
 * Level agen dari tabel `agent_levels` (seed dari fixture PRD §12A: Silver, Gold).
 * Sumber tunggal agar perubahan owner di price list langsung berlaku untuk harga agen.
 */
final class AgentLevels
{
    /**
     * @return list<array{code: string, label: string, discount_bps: int, min_order_qty: int, stock_visibility: string}>
     */
    public function all(): array
    {
        return array_values(AgentLevel::query()->orderBy('discount_bps')->get()->map->toRule()->all());
    }

    /**
     * @return array{code: string, label: string, discount_bps: int, min_order_qty: int, stock_visibility: string}|null
     */
    public function find(string $code): ?array
    {
        $query = AgentLevel::query()->where('code', $code);
        if (DB::transactionLevel() > 0) {
            $query->lockForUpdate();
        }

        return $query->first()?->toRule();
    }
}
