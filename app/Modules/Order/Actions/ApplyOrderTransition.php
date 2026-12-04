<?php

namespace App\Modules\Order\Actions;

use App\Modules\Order\Contracts\OrderTransitions;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\ActorType;
use App\Modules\Order\Domain\Exceptions\InvalidOrderTransition;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\OrderStatusHistory;
use App\Modules\Order\Domain\OrderTransition;
use Illuminate\Support\Facades\DB;

final class ApplyOrderTransition implements OrderTransitions
{
    public function apply(int $orderId, OrderTransition $transition, Actor $actor, ?string $reason = null): Order
    {
        if ($transition->createsOrder()) {
            throw InvalidOrderTransition::creationOnly($transition);
        }

        $reason = $reason !== null ? trim($reason) : null;

        if ($transition->requiresReason() && ($reason === null || $reason === '')) {
            throw InvalidOrderTransition::reasonRequired($transition);
        }

        if (! in_array($actor->type, $transition->actors(), true)) {
            throw InvalidOrderTransition::actorNotAllowed($transition, $actor->type);
        }

        return DB::transaction(function () use ($orderId, $transition, $actor, $reason): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $current = $order->status;

            if ($current->isFinal()) {
                throw InvalidOrderTransition::finalStatus($current);
            }

            if (! in_array($current, $transition->allowedFrom(), true)) {
                throw InvalidOrderTransition::notAllowedFrom($transition, $current);
            }

            if ($transition === OrderTransition::Cancel && $actor->type === ActorType::Customer) {
                $beforeProcessing = $current === OrderStatus::Confirmed
                    || ($current === OrderStatus::OnHold && $order->held_from === OrderStatus::Confirmed);

                if (! $beforeProcessing) {
                    throw InvalidOrderTransition::customerAfterProcessing();
                }
            }

            $target = $transition->to($order->held_from);

            $order->forceFill([
                'status' => $target,
                'held_from' => $transition === OrderTransition::Hold ? $current : null,
            ])->save();

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'transition' => $transition,
                'from_status' => $current,
                'to_status' => $target,
                'actor_type' => $actor->type,
                'actor_id' => $actor->id,
                'reason' => $reason,
                'created_at' => now(),
            ]);

            return $order->refresh();
        });
    }
}
