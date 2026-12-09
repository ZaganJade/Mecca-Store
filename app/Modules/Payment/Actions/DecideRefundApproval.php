<?php

namespace App\Modules\Payment\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Identity\Infrastructure\IdentityGates;
use App\Modules\Payment\Contracts\Data\RefundSummary;
use App\Modules\Payment\Contracts\Data\RequestRefundCommand;
use App\Modules\Payment\Contracts\Refunds;
use App\Modules\Payment\Domain\Exceptions\RefundLimitExceeded;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\RefundApproval;
use App\Modules\Payment\Domain\RefundApprovalStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class DecideRefundApproval
{
    public function __construct(
        private readonly Refunds $refunds,
        private readonly AuditLog $audit,
    ) {}

    /**
     * @return array{approval: RefundApproval, refund: RefundSummary|null}
     */
    public function handle(
        int $approvalId,
        bool $approve,
        string $notes,
        bool $confirmed,
        User $owner,
        ?string $manualTransferReference = null,
    ): array {
        Gate::forUser($owner)->authorize(IdentityGates::OWNER_ONLY);

        $notes = trim($notes);

        if (! $confirmed) {
            throw ValidationException::withMessages([
                'confirmed' => 'Konfirmasi keputusan approval wajib dicentang.',
            ]);
        }

        if (! $approve && $notes === '') {
            throw ValidationException::withMessages([
                'notes' => 'Alasan penolakan approval wajib diisi.',
            ]);
        }

        $approval = DB::transaction(function () use ($approvalId, $approve, $notes, $owner): RefundApproval {
            $approval = RefundApproval::query()
                ->whereKey($approvalId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($approval->status->isTerminal()) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan approval ini sudah diputuskan sebelumnya.',
                ]);
            }

            if ($approve) {
                $payment = Payment::query()
                    ->whereKey($approval->payment_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $remainingEligible = $payment->remainingEligibleRefundAmount();
                if (! $payment->status->isPaidLike() || $approval->amount > $remainingEligible) {
                    throw new RefundLimitExceeded($payment->id, $approval->amount, $remainingEligible);
                }
            }

            $before = ['status' => $approval->status->value];

            $approval->status = $approve ? RefundApprovalStatus::Approved : RefundApprovalStatus::Rejected;
            $approval->decided_by = $owner->id;
            $approval->decision_notes = $notes !== '' ? $notes : null;
            $approval->decided_at = CarbonImmutable::now();
            $approval->save();

            $this->audit->record(
                actorId: $owner->id,
                actorRole: (string) $owner->role->value,
                action: $approve ? 'refund.approval_approved' : 'refund.approval_rejected',
                objectType: 'refund_approval',
                objectId: (string) $approval->id,
                before: $before,
                after: [
                    'status' => $approval->status->value,
                    'amount' => $approval->amount,
                    'payment_id' => $approval->payment_id,
                ],
                reason: $notes !== '' ? $notes : $approval->reason,
                reference: $approval->return_number ?? $approval->idempotency_key,
            );

            return $approval->refresh();
        }, 3);

        if (! $approve) {
            return ['approval' => $approval, 'refund' => null];
        }

        // Eksekusi refund berjalan setelah transaksi approval commit agar panggilan gateway tetap di luar DB transaction.
        $summary = $this->refunds->request(new RequestRefundCommand(
            paymentId: $approval->payment_id,
            amount: $approval->amount,
            idempotencyKey: $approval->idempotency_key,
            reason: $approval->reason,
            confirmed: true,
            actor: $owner,
            returnId: $approval->return_id,
            returnNumber: $approval->return_number,
            refundApprovalId: $approval->id,
            manualTransferReference: $manualTransferReference,
            manualTransferDetails: $approval->manual_transfer_details,
        ));

        return [
            'approval' => $approval->refresh(),
            'refund' => $summary,
        ];
    }
}
