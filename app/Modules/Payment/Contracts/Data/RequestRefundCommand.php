<?php

namespace App\Modules\Payment\Contracts\Data;

use App\Models\User;

final readonly class RequestRefundCommand
{
    /**
     * @param  array<string, mixed>|null  $manualTransferDetails
     */
    public function __construct(
        public int $paymentId,
        public int $amount,
        public string $idempotencyKey,
        public string $reason,
        public bool $confirmed = true,
        public ?User $actor = null,
        public ?int $returnId = null,
        public ?string $returnNumber = null,
        public ?int $refundApprovalId = null,
        public ?string $manualTransferReference = null,
        public ?array $manualTransferDetails = null,
        public ?string $ipAddress = null,
    ) {}
}
