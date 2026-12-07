<?php

namespace App\Modules\Shipping\Actions;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Order\Contracts\OrderTransitions;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderTransition;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Payment\Contracts\OrderPaymentLookup;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Shipping\Domain\Exceptions\FulfillmentNotAllowed;
use Illuminate\Support\Facades\DB;

final class StartOrderFulfillment
{
    public function __construct(
        private readonly OrderTransitions $orderTransitions,
        private readonly OrderPaymentLookup $paymentLookup,
        private readonly AuditLog $auditLog,
    ) {}

    public function handle(Order $order, Actor $actor, ?string $ipAddress = null): Order
    {
        $this->assertPaymentEligibleForFulfillment($order);

        return DB::transaction(function () use ($order, $actor, $ipAddress): Order {
            $before = ['status' => $order->status->value];

            $updated = $this->orderTransitions->apply(
                orderId: $order->id,
                transition: OrderTransition::StartProcessing,
                actor: $actor,
            );

            $this->auditLog->record(
                actorId: $actor->id,
                actorRole: $actor->type->value,
                action: 'shipping.fulfillment_started',
                objectType: 'order',
                objectId: $updated->order_number,
                before: $before,
                after: [
                    'status' => $updated->status->value,
                    'payment_method' => $updated->payment_method->value,
                ],
                reason: null,
                ipAddress: $ipAddress,
                reference: $updated->order_number,
            );

            return $updated;
        });
    }

    private function assertPaymentEligibleForFulfillment(Order $order): void
    {
        if ($order->payment_method === PaymentMethod::Online) {
            if (! $this->paymentLookup->isPaid($order->id)) {
                throw FulfillmentNotAllowed::onlinePaymentNotPaid($order->order_number);
            }

            return;
        }

        // COD tidak harus paid sebelum fulfillment; hanya tolak jika payment gagal/dibatalkan/kedaluwarsa.
        $latestStatus = $this->paymentLookup->latestStatus($order->id);
        $blocked = [
            PaymentStatus::Failed->value,
            PaymentStatus::Cancelled->value,
            PaymentStatus::Expired->value,
        ];

        if ($latestStatus !== null && in_array($latestStatus, $blocked, true)) {
            throw FulfillmentNotAllowed::codPaymentBlocked($order->order_number, $latestStatus);
        }
    }
}
