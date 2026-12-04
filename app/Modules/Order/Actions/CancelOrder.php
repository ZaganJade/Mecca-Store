<?php

namespace App\Modules\Order\Actions;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Order\Contracts\OrderCancellations;
use App\Modules\Order\Contracts\OrderTransitions;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\ActorType;
use App\Modules\Order\Domain\Events\OrderCancelled;
use App\Modules\Order\Domain\Exceptions\InvalidOrderTransition;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\OrderStatusHistory;
use App\Modules\Order\Domain\OrderTransition;
use App\Modules\Order\Domain\PaymentMethod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pembatalan order (FR-018, AC-7.5, AC-7.6).
 *
 * - pending_payment memakai T-O05; confirmed/on_hold/processing/packed memakai T-O17.
 * - Setelah shipped ditolak, kecuali owner memberi pengecualian dengan alasan (BRULE-08).
 * - Reservasi dilepas dan jalur refund dibuka lewat event OrderCancelled (AD-12),
 *   bukan panggilan sinkron ke Inventory atau Payment.
 */
final class CancelOrder implements OrderCancellations
{
    public function __construct(
        private readonly OrderTransitions $transitions,
        private readonly AuditLog $auditLog,
    ) {}

    public function cancel(int $orderId, Actor $actor, string $reason, bool $ownerException = false): Order
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw InvalidOrderTransition::reasonRequired(OrderTransition::Cancel);
        }

        return DB::transaction(function () use ($orderId, $actor, $reason, $ownerException): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $previous = $order->status;

            if ($previous->isFinal()) {
                throw InvalidOrderTransition::finalStatus($previous);
            }

            $usedException = false;

            if ($previous->isAfterShipped()) {
                if (! $ownerException) {
                    throw InvalidOrderTransition::afterShipped();
                }

                if ($actor->type !== ActorType::Owner) {
                    throw InvalidOrderTransition::ownerExceptionOnly();
                }

                $order = $this->cancelWithOwnerException($order, $actor, $reason);
                $usedException = true;
            } else {
                $transition = $previous === OrderStatus::PendingPayment
                    ? OrderTransition::CancelUnpaid
                    : OrderTransition::Cancel;

                $order = $this->transitions->apply($order->id, $transition, $actor, $reason);
            }

            $requiresRefund = $order->payment_method === PaymentMethod::Online
                && $previous !== OrderStatus::PendingPayment;

            $this->auditLog->record(
                actorRole: $actor->type->value,
                actorId: $actor->id,
                action: $usedException ? 'order.cancelled_owner_exception' : 'order.cancelled',
                objectType: 'order',
                objectId: $order->order_number,
                before: ['status' => $previous->value],
                after: ['status' => $order->status->value, 'requires_refund' => $requiresRefund],
                reason: $reason,
            );

            event(new OrderCancelled(
                eventId: (string) Str::ulid(),
                orderId: $order->id,
                orderNumber: $order->order_number,
                previousStatus: $previous->value,
                requiresRefund: $requiresRefund,
                ownerException: $usedException,
                occurredAt: now(),
            ));

            return $order;
        });
    }

    private function cancelWithOwnerException(Order $order, Actor $actor, string $reason): Order
    {
        $previous = $order->status;

        $order->forceFill(['status' => OrderStatus::Cancelled, 'held_from' => null])->save();

        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'transition' => OrderTransition::Cancel,
            'from_status' => $previous,
            'to_status' => OrderStatus::Cancelled,
            'actor_type' => $actor->type,
            'actor_id' => $actor->id,
            'reason' => $reason,
            'is_exception' => true,
            'created_at' => now(),
        ]);

        return $order->refresh();
    }
}
