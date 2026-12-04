<?php

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Inventory\Domain\StockMovement;
use App\Modules\Inventory\Domain\StockMovementType;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class RecordStockMovement
{
    public function handle(
        int $variantId,
        StockMovementType $type,
        int $quantity,
        ?int $actorId = null,
        ?string $reason = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
    ): StockMovement {
        if ($quantity === 0 || ($type !== StockMovementType::Adjust && $quantity < 0)) {
            throw new InvalidArgumentException('Jumlah movement tidak valid.');
        }

        return DB::transaction(function () use ($variantId, $type, $quantity, $actorId, $reason, $referenceType, $referenceId): StockMovement {
            $balance = StockBalance::query()->firstOrCreate(
                ['product_variant_id' => $variantId],
                ['on_hand' => 0, 'reserved' => 0],
            );

            $balance = StockBalance::query()->whereKey($balance->id)->lockForUpdate()->firstOrFail();

            $onHand = $balance->on_hand;
            $reserved = $balance->reserved;

            switch ($type) {
                case StockMovementType::In:
                case StockMovementType::Return:
                    $onHand += $quantity;
                    break;
                case StockMovementType::Out:
                    if ($quantity > $onHand) {
                        throw new DomainException('Stok on hand tidak cukup.');
                    }
                    $onHand -= $quantity;
                    break;
                case StockMovementType::Reserve:
                    if ($quantity > $onHand - $reserved) {
                        throw new DomainException('Stok tersedia tidak cukup untuk reservasi.');
                    }
                    $reserved += $quantity;
                    break;
                case StockMovementType::Release:
                    if ($quantity > $reserved) {
                        throw new DomainException('Reservasi tidak cukup untuk dilepas.');
                    }
                    $reserved -= $quantity;
                    break;
                case StockMovementType::Adjust:
                    if ($onHand + $quantity < 0) {
                        throw new DomainException('Penyesuaian membuat stok negatif.');
                    }
                    $onHand += $quantity;
                    break;
            }

            if ($onHand < $reserved) {
                throw new DomainException('Stok on hand tidak boleh kurang dari stok yang direservasi.');
            }

            $balance->forceFill(['on_hand' => $onHand, 'reserved' => $reserved])->save();

            return StockMovement::query()->create([
                'product_variant_id' => $variantId,
                'type' => $type,
                'quantity' => $quantity,
                'balance_after' => $onHand - $reserved,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'actor_id' => $actorId,
                'reason' => $reason,
            ]);
        });
    }
}
