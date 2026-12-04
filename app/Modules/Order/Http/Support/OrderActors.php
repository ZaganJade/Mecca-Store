<?php

namespace App\Modules\Order\Http\Support;

use App\Models\User;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;

/**
 * Menerjemahkan pengguna login ke aktor matriks FSD 5.3.2 dan opsi pembatalan di UI.
 */
final class OrderActors
{
    public static function staff(User $user): Actor
    {
        return $user->role === UserRole::Owner ? Actor::owner($user->id) : Actor::admin($user->id);
    }

    public static function customerCanCancel(Order $order): bool
    {
        return $order->status === OrderStatus::PendingPayment
            || $order->status === OrderStatus::Confirmed
            || ($order->status === OrderStatus::OnHold && $order->held_from === OrderStatus::Confirmed);
    }

    /**
     * @return array{allowed: bool, owner_exception: bool}
     */
    public static function staffCancellation(User $user, Order $order): array
    {
        return [
            'allowed' => ! $order->status->isFinal() && ! $order->status->isAfterShipped(),
            'owner_exception' => $user->role === UserRole::Owner && $order->status->isAfterShipped(),
        ];
    }
}
