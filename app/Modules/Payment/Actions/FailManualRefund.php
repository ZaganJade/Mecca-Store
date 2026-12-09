<?php

namespace App\Modules\Payment\Actions;

use App\Models\User;
use App\Modules\Payment\Contracts\Data\RefundSummary;
use App\Modules\Payment\Domain\Refund;
use App\Modules\Payment\Domain\RefundChannel;
use Illuminate\Validation\ValidationException;

final class FailManualRefund
{
    public function __construct(
        private readonly RefundFinalizer $finalizer,
    ) {}

    public function handle(
        int $refundId,
        string $reason,
        bool $confirmed,
        User $actor,
    ): RefundSummary {
        $reason = trim($reason);

        if (! $confirmed) {
            throw ValidationException::withMessages([
                'confirmed' => 'Konfirmasi kegagalan transfer manual wajib dicentang.',
            ]);
        }

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan kegagalan transfer manual wajib diisi.',
            ]);
        }

        $refund = Refund::query()->findOrFail($refundId);

        if ($refund->channel !== RefundChannel::ManualTransfer) {
            throw ValidationException::withMessages([
                'channel' => 'Aksi ini hanya berlaku untuk refund transfer manual (COD).',
            ]);
        }

        $updated = $this->finalizer->markFailed(
            refundId: $refund->id,
            failureReason: $reason,
            providerRefundRef: null,
            actor: $actor,
        );

        return RefundSummary::fromModel($updated);
    }
}
