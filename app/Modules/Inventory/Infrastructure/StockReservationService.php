<?php

namespace App\Modules\Inventory\Infrastructure;

use App\Modules\Inventory\Contracts\StockReservations;
use App\Modules\Inventory\Domain\InsufficientStock;
use App\Modules\Inventory\Domain\ReservationStatus;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Inventory\Domain\StockMovement;
use App\Modules\Inventory\Domain\StockMovementType;
use App\Modules\Inventory\Domain\StockReservation;
use App\Modules\Order\Domain\PaymentMethod;
use DateTimeInterface;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class StockReservationService implements StockReservations
{
    public function __construct(private readonly ReservationExpiryPolicy $expiryPolicy) {}

    public function reserveForPaymentMethod(int $orderId, array $lines, PaymentMethod $method): void
    {
        $this->reserve($orderId, $lines, $this->expiryPolicy->expiresAt($method));
    }

    public function reserve(int $orderId, array $lines, DateTimeInterface $expiresAt): void
    {
        ksort($lines, SORT_NUMERIC);

        DB::transaction(function () use ($orderId, $lines, $expiresAt): void {
            foreach ($lines as $variantId => $quantity) {
                if ($quantity <= 0) {
                    throw new InvalidArgumentException('Jumlah reservasi harus lebih dari nol.');
                }

                $balance = $this->lockedBalance($variantId);
                $reservation = StockReservation::query()
                    ->where('order_id', $orderId)
                    ->where('product_variant_id', $variantId)
                    ->lockForUpdate()
                    ->first(['id']);

                if ($reservation !== null) {
                    continue;
                }

                $available = max(0, $balance->on_hand - $balance->reserved);

                if ($quantity > $available) {
                    throw new InsufficientStock($variantId, $available);
                }

                $balance->forceFill(['reserved' => $balance->reserved + $quantity])->save();

                StockMovement::query()->create([
                    'product_variant_id' => $variantId,
                    'type' => StockMovementType::Reserve,
                    'quantity' => $quantity,
                    'balance_after' => max(0, $balance->on_hand - $balance->reserved),
                    'reference_type' => 'order',
                    'reference_id' => $orderId,
                    'reason' => "Reservasi order #{$orderId}",
                ]);

                StockReservation::query()->create([
                    'order_id' => $orderId,
                    'product_variant_id' => $variantId,
                    'quantity' => $quantity,
                    'status' => ReservationStatus::Active,
                    'expires_at' => $expiresAt,
                ]);
            }
        }, 3);
    }

    public function release(int $orderId, string $reason): void
    {
        DB::transaction(function () use ($orderId, $reason): void {
            $reservations = StockReservation::query()
                ->where('order_id', $orderId)
                ->where('status', ReservationStatus::Active)
                ->lockForUpdate()
                ->get();

            foreach ($reservations as $reservation) {
                $this->releaseOne($reservation, $reason);
            }
        }, 3);
    }

    public function commit(int $orderId): void
    {
        DB::transaction(function () use ($orderId): void {
            $reservations = StockReservation::query()
                ->where('order_id', $orderId)
                ->where('status', ReservationStatus::Active)
                ->lockForUpdate()
                ->get();

            foreach ($reservations as $reservation) {
                $balance = $this->lockedBalance($reservation->product_variant_id);

                if ($reservation->quantity > $balance->on_hand || $reservation->quantity > $balance->reserved) {
                    throw new DomainException('Saldo tidak konsisten saat commit reservasi.');
                }

                $balance->forceFill([
                    'on_hand' => $balance->on_hand - $reservation->quantity,
                    'reserved' => $balance->reserved - $reservation->quantity,
                ])->save();

                StockMovement::query()->create([
                    'product_variant_id' => $reservation->product_variant_id,
                    'type' => StockMovementType::Out,
                    'quantity' => $reservation->quantity,
                    'balance_after' => max(0, $balance->on_hand - $balance->reserved),
                    'reference_type' => 'order',
                    'reference_id' => $orderId,
                    'reason' => "Commit reservasi order #{$orderId}",
                ]);

                $reservation->forceFill(['status' => ReservationStatus::Consumed])->save();
            }
        }, 3);
    }

    public function isCommitted(int $orderId): bool
    {
        $reservations = StockReservation::query()->where('order_id', $orderId)->get(['status']);

        return $reservations->isNotEmpty()
            && $reservations->every(fn (StockReservation $reservation): bool => $reservation->status === ReservationStatus::Consumed);
    }

    public function releaseExpired(): int
    {
        return DB::transaction(function (): int {
            $reservations = StockReservation::query()
                ->where('status', ReservationStatus::Active)
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', now())
                ->lockForUpdate()
                ->get();

            foreach ($reservations as $reservation) {
                $this->releaseOne($reservation, 'expired');
            }

            return $reservations->count();
        }, 3);
    }

    private function lockedBalance(int $variantId): StockBalance
    {
        $balance = StockBalance::query()->firstOrCreate(
            ['product_variant_id' => $variantId],
            ['on_hand' => 0, 'reserved' => 0],
        );

        return StockBalance::query()->whereKey($balance->id)->lockForUpdate()->firstOrFail();
    }

    private function releaseOne(StockReservation $reservation, string $reason): void
    {
        $balance = $this->lockedBalance($reservation->product_variant_id);

        if ($reservation->quantity > $balance->reserved) {
            throw new DomainException('Saldo reserved tidak konsisten saat melepas reservasi.');
        }

        $balance->forceFill(['reserved' => $balance->reserved - $reservation->quantity])->save();

        StockMovement::query()->create([
            'product_variant_id' => $reservation->product_variant_id,
            'type' => StockMovementType::Release,
            'quantity' => $reservation->quantity,
            'balance_after' => max(0, $balance->on_hand - $balance->reserved),
            'reference_type' => 'order',
            'reference_id' => $reservation->order_id,
            'reason' => "Release reservasi ({$reason})",
        ]);

        $reservation->forceFill([
            'status' => ReservationStatus::Released,
            'released_reason' => $reason,
        ])->save();
    }
}
