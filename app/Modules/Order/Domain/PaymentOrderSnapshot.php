<?php

namespace App\Modules\Order\Domain;

use Carbon\CarbonImmutable;

final readonly class PaymentOrderSnapshot
{
    public function __construct(
        public int $id,
        public string $number,
        public string $email,
        public int $total,
        public PaymentMethod $method,
        public OrderStatus $status,
        public ?CarbonImmutable $expiresAt,
    ) {}

    public function canStartOnlinePayment(): bool
    {
        return $this->method === PaymentMethod::Online
            && $this->status === OrderStatus::PendingPayment
            && $this->total > 0
            && ($this->expiresAt === null || $this->expiresAt->isFuture());
    }
}
