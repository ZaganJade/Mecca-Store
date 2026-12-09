<?php

namespace App\Modules\Payment\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Payment\Domain\Exceptions\RefundLimitExceeded;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\RefundApproval;
use App\Modules\Payment\Domain\RefundApprovalStatus;
use App\Modules\Payment\Domain\RefundChannel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RequestRefundApproval
{
    public function __construct(
        private readonly Settings $settings,
        private readonly AuditLog $audit,
    ) {}

    /**
     * @param  array<string, mixed>|null  $manualTransferDetails
     */
    public function handle(
        int $paymentId,
        int $amount,
        string $idempotencyKey,
        string $reason,
        bool $confirmed,
        User $actor,
        ?int $returnId = null,
        ?string $returnNumber = null,
        ?array $manualTransferDetails = null,
    ): RefundApproval {
        $reason = trim($reason);
        $idempotencyKey = trim($idempotencyKey);

        if (! $confirmed) {
            throw ValidationException::withMessages([
                'confirmed' => 'Konfirmasi eksplisit wajib dicentang.',
            ]);
        }

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan pengajuan approval refund wajib diisi.',
            ]);
        }

        if ($idempotencyKey === '' || $amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal refund dan kunci idempotensi harus valid.',
            ]);
        }

        $threshold = max(0, (int) ($this->settings->get('refund.approval_threshold', 0) ?? 0));

        return DB::transaction(function () use (
            $paymentId,
            $amount,
            $idempotencyKey,
            $reason,
            $actor,
            $returnId,
            $returnNumber,
            $manualTransferDetails,
            $threshold,
        ): RefundApproval {
            $payment = Payment::query()
                ->whereKey($paymentId)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = RefundApproval::query()
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if ($existing->payment_id !== $payment->id || $existing->amount !== $amount) {
                    throw ValidationException::withMessages([
                        'idempotency_key' => 'Kunci idempotensi approval sudah dipakai untuk pengajuan lain.',
                    ]);
                }

                return $existing;
            }

            if (! $payment->status->isPaidLike()) {
                throw new RefundLimitExceeded($payment->id, $amount, 0, 'Pembayaran belum berstatus paid.');
            }

            $remainingEligible = $payment->remainingEligibleRefundAmount();
            if ($amount > $remainingEligible) {
                throw new RefundLimitExceeded($payment->id, $amount, $remainingEligible);
            }

            $approval = RefundApproval::query()->create([
                'payment_id' => $payment->id,
                'return_id' => $returnId,
                'return_number' => $returnNumber,
                'idempotency_key' => $idempotencyKey,
                'channel' => $payment->isCod() ? RefundChannel::ManualTransfer : RefundChannel::Gateway,
                'amount' => $amount,
                'threshold_snapshot' => $threshold,
                'status' => RefundApprovalStatus::Pending,
                'reason' => $reason,
                'manual_transfer_details' => $manualTransferDetails,
                'requested_by' => $actor->id,
            ]);

            $this->audit->record(
                actorId: $actor->id,
                actorRole: (string) $actor->role->value,
                action: 'refund.approval_requested',
                objectType: 'refund_approval',
                objectId: (string) $approval->id,
                before: null,
                after: [
                    'payment_id' => $payment->id,
                    'amount' => $amount,
                    'threshold_snapshot' => $threshold,
                    'status' => $approval->status->value,
                    'idempotency_key' => $idempotencyKey,
                ],
                reason: $reason,
                reference: $returnNumber ?? $idempotencyKey,
            );

            return $approval;
        }, 3);
    }
}
