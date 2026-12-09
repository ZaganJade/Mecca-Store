<?php

namespace App\Modules\Payment\Actions;

use App\Models\User;
use App\Modules\Payment\Contracts\Data\RefundSummary;
use App\Modules\Payment\Domain\Refund;
use App\Modules\Payment\Domain\RefundChannel;
use Illuminate\Validation\ValidationException;

final class CompleteManualRefund
{
    public function __construct(
        private readonly RefundFinalizer $finalizer,
    ) {}

    public function handle(
        int $refundId,
        string $transferReference,
        string $notes,
        bool $confirmed,
        User $actor,
    ): RefundSummary {
        $transferReference = trim($transferReference);
        $notes = trim($notes);

        if (! $confirmed) {
            throw ValidationException::withMessages([
                'confirmed' => 'Konfirmasi penyelesaian transfer manual wajib dicentang.',
            ]);
        }

        if ($transferReference === '') {
            throw ValidationException::withMessages([
                'manual_transfer_reference' => 'Nomor referensi bukti transfer manual wajib diisi.',
            ]);
        }

        $refund = Refund::query()->findOrFail($refundId);

        if ($refund->channel !== RefundChannel::ManualTransfer) {
            throw ValidationException::withMessages([
                'channel' => 'Aksi penyelesaian transfer manual hanya berlaku untuk refund COD/manual.',
            ]);
        }

        $updated = $this->finalizer->markSucceeded(
            refundId: $refund->id,
            providerRefundRef: null,
            manualTransferReference: $transferReference,
            actor: $actor,
            auditAction: 'refund.manual_completed',
            notes: $notes !== '' ? $notes : $refund->reason,
        );

        return RefundSummary::fromModel($updated);
    }
}
