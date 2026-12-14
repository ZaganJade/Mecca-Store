<?php

namespace App\Modules\Order\Actions;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Order\Contracts\OrderTransitions;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderTransition;
use Illuminate\Support\Facades\DB;

/**
 * Penahanan order (T-O07) dan pelepasannya ke held_from (T-O08), AKS-06:
 * reason wajib, admin/owner, tercatat di activity log. Matriks tetap dijaga ApplyOrderTransition.
 */
final class HoldOrder
{
    public function __construct(
        private readonly OrderTransitions $transitions,
        private readonly AuditLog $auditLog,
    ) {}

    public function hold(int $orderId, Actor $actor, string $reason): Order
    {
        return $this->apply($orderId, OrderTransition::Hold, $actor, $reason, 'order.held');
    }

    public function release(int $orderId, Actor $actor, string $reason): Order
    {
        return $this->apply($orderId, OrderTransition::Release, $actor, $reason, 'order.released');
    }

    private function apply(int $orderId, OrderTransition $transition, Actor $actor, string $reason, string $action): Order
    {
        return DB::transaction(function () use ($orderId, $transition, $actor, $reason, $action): Order {
            $before = Order::query()->findOrFail($orderId)->status;
            $order = $this->transitions->apply($orderId, $transition, $actor, trim($reason));

            $this->auditLog->record(
                actorId: $actor->id,
                actorRole: $actor->type->value,
                action: $action,
                objectType: 'order',
                objectId: $order->order_number,
                before: ['status' => $before->value],
                after: ['status' => $order->status->value],
                reason: trim($reason),
            );

            return $order;
        });
    }
}
