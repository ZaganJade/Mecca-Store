<?php

namespace App\Modules\Payment\Contracts\Data;

use App\Modules\Payment\Domain\Refund;
use Carbon\CarbonImmutable;

final readonly class RefundSummary
{
    public function __construct(
        public int $id,
        public string $refundNumber,
        public int $paymentId,
        public ?int $returnId,
        public ?string $returnNumber,
        public string $idempotencyKey,
        public string $channel,
        public string $status,
        public int $amount,
        public ?string $providerRefundRef,
        public ?string $manualTransferReference,
        public ?int $reconciliationItemId,
        public ?string $failureReason,
        public ?CarbonImmutable $succeededAt,
        public ?CarbonImmutable $failedAt,
    ) {}

    public static function fromModel(Refund $refund): self
    {
        return new self(
            id: $refund->id,
            refundNumber: $refund->refund_number,
            paymentId: $refund->payment_id,
            returnId: $refund->return_id,
            returnNumber: $refund->return_number,
            idempotencyKey: $refund->idempotency_key,
            channel: $refund->channel->value,
            status: $refund->status->value,
            amount: $refund->amount,
            providerRefundRef: $refund->provider_refund_ref,
            manualTransferReference: $refund->manual_transfer_reference,
            reconciliationItemId: $refund->reconciliation_item_id,
            failureReason: $refund->failure_reason,
            succeededAt: $refund->succeeded_at,
            failedAt: $refund->failed_at,
        );
    }
}
