<?php

namespace App\Modules\Payment\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Payment\Contracts\Data\RefundRequest as GatewayRefundRequest;
use App\Modules\Payment\Contracts\Data\RefundSummary;
use App\Modules\Payment\Contracts\PaymentGatewayPort;
use App\Modules\Payment\Domain\Exceptions\RefundLimitExceeded;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\Refund;
use App\Modules\Payment\Domain\RefundChannel;
use App\Modules\Payment\Domain\RefundStatus;
use App\Support\ProviderException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RetryFailedRefund
{
    public function __construct(
        private readonly PaymentGatewayPort $gateway,
        private readonly AuditLog $audit,
        private readonly RefundFinalizer $finalizer,
    ) {}

    public function handle(
        int $refundId,
        string $reason,
        bool $confirmed,
        ?User $actor = null,
    ): RefundSummary {
        $reason = trim($reason);

        if (! $confirmed) {
            throw ValidationException::withMessages([
                'confirmed' => 'Konfirmasi retry refund wajib dicentang.',
            ]);
        }

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan retry refund wajib diisi.',
            ]);
        }

        /** @var array{refund: Refund, providerRef: string|null, isGateway: bool} $prepared */
        $prepared = DB::transaction(function () use ($refundId, $reason, $actor): array {
            $refund = Refund::query()->whereKey($refundId)->lockForUpdate()->firstOrFail();
            $payment = Payment::query()->whereKey($refund->payment_id)->lockForUpdate()->firstOrFail();

            $before = [
                'status' => $refund->status->value,
                'attempt_count' => $refund->attempt_count,
            ];

            // Pastikan transisi hanya valid dari failed -> processing (FSD 5.3.3).
            $refund->transitionTo(RefundStatus::Processing);

            $remainingEligible = $payment->remainingEligibleRefundAmount();
            if (! $payment->status->isPaidLike() || $refund->amount > $remainingEligible) {
                throw new RefundLimitExceeded($payment->id, $refund->amount, $remainingEligible);
            }

            $refund->attempt_count += 1;
            $refund->save();

            $this->audit->record(
                actorId: $actor?->id,
                actorRole: $actor !== null ? (string) $actor->role->value : 'system',
                action: 'refund.retried',
                objectType: 'refund',
                objectId: (string) $refund->id,
                before: $before,
                after: [
                    'status' => $refund->status->value,
                    'attempt_count' => $refund->attempt_count,
                    'idempotency_key' => $refund->idempotency_key,
                ],
                reason: $reason,
                reference: $refund->refund_number,
            );

            return [
                'refund' => $refund,
                'providerRef' => $payment->provider_ref,
                'isGateway' => $refund->channel === RefundChannel::Gateway,
            ];
        }, 3);

        $refund = $prepared['refund'];

        if (! $prepared['isGateway']) {
            return RefundSummary::fromModel($refund);
        }

        // Panggilan gateway di luar transaksi dengan idempotency_key yang sama.
        try {
            $gatewayResult = $this->gateway->refund(new GatewayRefundRequest(
                providerRef: (string) $prepared['providerRef'],
                amount: $refund->amount,
                reason: $refund->reason,
                idempotencyKey: $refund->idempotency_key,
            ));

            $refund = $this->finalizer->applyGatewayResult(
                refundId: $refund->id,
                result: $gatewayResult,
                actor: $actor,
            );
        } catch (ProviderException $e) {
            $refund = $this->finalizer->markFailed(
                refundId: $refund->id,
                failureReason: "[{$e->errorCode}] {$e->getMessage()}",
                providerRefundRef: null,
                actor: $actor,
            );
        }

        return RefundSummary::fromModel($refund);
    }
}
