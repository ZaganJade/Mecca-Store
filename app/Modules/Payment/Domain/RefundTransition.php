<?php

namespace App\Modules\Payment\Domain;

use App\Modules\Payment\Domain\Exceptions\InvalidRefundTransition;

final class RefundTransition
{
    /**
     * Matriks transisi status refund (FSD 5.3.3, BRULE-28).
     *
     * @return list<RefundStatus>
     */
    public static function allowedTargets(RefundStatus $from): array
    {
        return match ($from) {
            RefundStatus::Processing => [
                RefundStatus::Succeeded,
                RefundStatus::Failed,
            ],
            RefundStatus::Failed => [
                RefundStatus::Processing,
            ],
            RefundStatus::Succeeded => [],
        };
    }

    public static function canTransition(RefundStatus $from, RefundStatus $to): bool
    {
        return in_array($to, self::allowedTargets($from), true);
    }

    public static function assertAllowed(RefundStatus $from, RefundStatus $to): void
    {
        if (! self::canTransition($from, $to)) {
            throw new InvalidRefundTransition($from, $to);
        }
    }
}
