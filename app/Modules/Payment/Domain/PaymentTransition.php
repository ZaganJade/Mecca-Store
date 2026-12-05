<?php

namespace App\Modules\Payment\Domain;

use App\Modules\Payment\Domain\Exceptions\InvalidPaymentTransition;

final class PaymentTransition
{
    /**
     * Matriks transisi status payment (FSD 5.3.3, BRULE-28).
     *
     * @return list<PaymentStatus>
     */
    public static function allowedTargets(PaymentStatus $from): array
    {
        return match ($from) {
            PaymentStatus::Initiated => [
                PaymentStatus::Pending,
                PaymentStatus::Failed,
                PaymentStatus::Expired,
                PaymentStatus::Cancelled,
            ],
            PaymentStatus::Pending => [
                PaymentStatus::Paid,
                PaymentStatus::Failed,
                PaymentStatus::Expired,
                PaymentStatus::Cancelled,
                PaymentStatus::UnderReview,
            ],
            PaymentStatus::UnderReview => [
                PaymentStatus::Paid,
                PaymentStatus::Failed,
                PaymentStatus::Expired,
                PaymentStatus::Cancelled,
                PaymentStatus::Refunded,
            ],
            PaymentStatus::Expired,
            PaymentStatus::Cancelled,
            PaymentStatus::Failed => [
                PaymentStatus::UnderReview,
            ],
            PaymentStatus::Paid => [
                PaymentStatus::PartiallyRefunded,
                PaymentStatus::Refunded,
            ],
            PaymentStatus::PartiallyRefunded => [
                PaymentStatus::PartiallyRefunded,
                PaymentStatus::Refunded,
            ],
            PaymentStatus::Refunded => [],
        };
    }

    public static function canTransition(PaymentStatus $from, PaymentStatus $to): bool
    {
        return in_array($to, self::allowedTargets($from), true);
    }

    public static function assertAllowed(PaymentStatus $from, PaymentStatus $to): void
    {
        if (! self::canTransition($from, $to)) {
            throw new InvalidPaymentTransition($from, $to);
        }
    }
}
