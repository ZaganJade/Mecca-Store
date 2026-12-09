<?php

namespace App\Modules\Payment\Actions;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Identity\Infrastructure\IdentityGates;
use App\Modules\Payment\Contracts\Data\RefundRequest as GatewayRefundRequest;
use App\Modules\Payment\Contracts\Data\RefundSummary;
use App\Modules\Payment\Contracts\Data\RequestRefundCommand;
use App\Modules\Payment\Contracts\PaymentGatewayPort;
use App\Modules\Payment\Contracts\Refunds;
use App\Modules\Payment\Domain\Exceptions\RefundApprovalRequired;
use App\Modules\Payment\Domain\Exceptions\RefundLimitExceeded;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\Refund;
use App\Modules\Payment\Domain\RefundApproval;
use App\Modules\Payment\Domain\RefundApprovalStatus;
use App\Modules\Payment\Domain\RefundChannel;
use App\Modules\Payment\Domain\RefundStatus;
use App\Support\ProviderException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class RequestRefund implements Refunds
{
    public function __construct(
        private readonly PaymentGatewayPort $gateway,
        private readonly Settings $settings,
        private readonly AuditLog $audit,
        private readonly RefundFinalizer $finalizer,
    ) {}

    public function request(RequestRefundCommand $command): RefundSummary
    {
        $reason = trim($command->reason);
        $idempotencyKey = trim($command->idempotencyKey);

        if (! $command->confirmed) {
            throw ValidationException::withMessages([
                'confirmed' => 'Konfirmasi eksplisit wajib dicentang sebelum memproses refund.',
            ]);
        }

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan refund wajib diisi.',
            ]);
        }

        if ($idempotencyKey === '') {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Kunci idempotensi refund wajib diisi.',
            ]);
        }

        if ($command->amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal refund harus lebih besar dari 0.',
            ]);
        }

        $threshold = max(0, (int) ($this->settings->get('refund.approval_threshold', 0) ?? 0));

        /** @var array{refund: Refund, shouldCallGateway: bool, providerRef: string|null, completeManualImmediately: bool} $reserved */
        $reserved = DB::transaction(function () use ($command, $reason, $idempotencyKey, $threshold): array {
            $payment = Payment::query()
                ->whereKey($command->paymentId)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = Refund::query()
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if ($existing->payment_id !== $payment->id || $existing->amount !== $command->amount) {
                    throw ValidationException::withMessages([
                        'idempotency_key' => 'Kunci idempotensi sudah digunakan oleh transaksi refund lain dengan parameter berbeda.',
                    ]);
                }

                return [
                    'refund' => $existing,
                    'shouldCallGateway' => false,
                    'providerRef' => $payment->provider_ref,
                    'completeManualImmediately' => false,
                ];
            }

            if (! $payment->status->isPaidLike()) {
                throw new RefundLimitExceeded(
                    paymentId: $payment->id,
                    requestedAmount: $command->amount,
                    remainingEligibleAmount: 0,
                    message: 'Pembayaran belum berstatus paid sehingga belum memiliki nominal eligible untuk refund.',
                );
            }

            $remainingEligible = $payment->remainingEligibleRefundAmount();

            if ($command->amount > $remainingEligible) {
                throw new RefundLimitExceeded(
                    paymentId: $payment->id,
                    requestedAmount: $command->amount,
                    remainingEligibleAmount: $remainingEligible,
                );
            }

            $approvedBy = null;
            $approvedAt = null;
            $approvalId = null;

            if ($command->amount > $threshold) {
                $isOwner = $command->actor !== null
                    && Gate::forUser($command->actor)->allows(IdentityGates::OWNER_ONLY);

                if ($command->refundApprovalId !== null) {
                    $approval = RefundApproval::query()
                        ->whereKey($command->refundApprovalId)
                        ->lockForUpdate()
                        ->first();

                    if (
                        $approval === null
                        || $approval->status !== RefundApprovalStatus::Approved
                        || $approval->payment_id !== $payment->id
                        || $approval->amount !== $command->amount
                        || $approval->idempotency_key !== $idempotencyKey
                    ) {
                        throw new RefundApprovalRequired($command->amount, $threshold);
                    }

                    $approvalId = $approval->id;
                    $approvedBy = $approval->decided_by;
                    $approvedAt = $approval->decided_at ?? CarbonImmutable::now();
                } elseif ($isOwner) {
                    $approvedBy = $command->actor->id;
                    $approvedAt = CarbonImmutable::now();
                } else {
                    throw new RefundApprovalRequired($command->amount, $threshold);
                }
            }

            $channel = $payment->isCod() ? RefundChannel::ManualTransfer : RefundChannel::Gateway;

            if ($channel === RefundChannel::Gateway && ($payment->provider_ref === null || trim($payment->provider_ref) === '')) {
                throw ValidationException::withMessages([
                    'payment_id' => 'Referensi provider pembayaran tidak tersedia untuk refund gateway.',
                ]);
            }

            $refund = Refund::query()->create([
                'refund_number' => $this->generateRefundNumber(),
                'payment_id' => $payment->id,
                'return_id' => $command->returnId,
                'return_number' => $command->returnNumber,
                'refund_approval_id' => $approvalId,
                'idempotency_key' => $idempotencyKey,
                'channel' => $channel,
                'provider' => $channel === RefundChannel::ManualTransfer ? 'manual_transfer' : $payment->provider,
                'status' => RefundStatus::Processing,
                'amount' => $command->amount,
                'reason' => $reason,
                'manual_transfer_details' => $command->manualTransferDetails,
                'attempt_count' => 1,
                'requested_by' => $command->actor?->id,
                'approved_by' => $approvedBy,
                'approved_at' => $approvedAt,
            ]);

            $this->audit->record(
                actorId: $command->actor?->id,
                actorRole: $command->actor !== null ? (string) $command->actor->role->value : 'system',
                action: 'refund.requested',
                objectType: 'refund',
                objectId: (string) $refund->id,
                before: [
                    'remaining_eligible_amount' => $remainingEligible,
                ],
                after: [
                    'status' => $refund->status->value,
                    'channel' => $refund->channel->value,
                    'amount' => $refund->amount,
                    'idempotency_key' => $refund->idempotency_key,
                    'return_number' => $refund->return_number,
                    'approved_by' => $refund->approved_by,
                ],
                reason: $reason,
                reference: $refund->refund_number,
            );

            $manualRef = $command->manualTransferReference !== null ? trim($command->manualTransferReference) : '';

            return [
                'refund' => $refund,
                'shouldCallGateway' => $channel === RefundChannel::Gateway,
                'providerRef' => $payment->provider_ref,
                'completeManualImmediately' => $channel === RefundChannel::ManualTransfer && $manualRef !== '',
            ];
        }, 3);

        $refund = $reserved['refund'];

        if ($reserved['completeManualImmediately']) {
            $refund = $this->finalizer->markSucceeded(
                refundId: $refund->id,
                providerRefundRef: null,
                manualTransferReference: trim((string) $command->manualTransferReference),
                actor: $command->actor,
                auditAction: 'refund.manual_completed',
                notes: $reason,
            );

            return RefundSummary::fromModel($refund);
        }

        if (! $reserved['shouldCallGateway']) {
            return RefundSummary::fromModel($refund);
        }

        // ARC-P02 & AD-2: Panggilan provider wajib berada di luar transaksi database.
        try {
            $gatewayResult = $this->gateway->refund(new GatewayRefundRequest(
                providerRef: (string) $reserved['providerRef'],
                amount: $refund->amount,
                reason: $refund->reason,
                idempotencyKey: $refund->idempotency_key,
            ));

            $refund = $this->finalizer->applyGatewayResult(
                refundId: $refund->id,
                result: $gatewayResult,
                actor: $command->actor,
            );
        } catch (ProviderException $e) {
            $refund = $this->finalizer->markFailed(
                refundId: $refund->id,
                failureReason: "[{$e->errorCode}] {$e->getMessage()}",
                providerRefundRef: null,
                actor: $command->actor,
            );
        }

        return RefundSummary::fromModel($refund);
    }

    private function generateRefundNumber(): string
    {
        return sprintf(
            'RFD-%s-%s',
            CarbonImmutable::now()->format('Ymd'),
            strtoupper(Str::random(8)),
        );
    }
}
