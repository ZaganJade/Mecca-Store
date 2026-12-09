<?php

namespace App\Modules\Payment\Jobs;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Payment\Contracts\Data\GatewayPaymentStatus;
use App\Modules\Payment\Contracts\PaymentGatewayPort;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Payment\Domain\ReconciliationItem;
use App\Support\ProviderException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Rekonsiliasi periodik payment provider vs internal (ARC-03, AC-6.5).
 *
 * Mencari dana yang sudah diterima provider tetapi belum tercatat paid
 * (webhook hilang, terlambat, atau nominal berbeda). Payment tidak pernah
 * ditandai paid otomatis: ia masuk under_review dengan satu item rekonsiliasi
 * terbuka, lalu owner memutuskan (AKS-05). Pemanggilan provider di luar
 * transaksi (AD-2); kegagalan satu payment tidak menghentikan yang lain.
 */
final class ReconcilePayments implements ShouldQueue
{
    use Queueable;

    /** ponytail: jendela tetap 7 hari; perlebar bila provider asli butuh jendela lebih panjang. */
    private const LOOKBACK_DAYS = 7;

    private const UNPAID = [PaymentStatus::Pending, PaymentStatus::Expired, PaymentStatus::Failed, PaymentStatus::Cancelled];

    public function handle(PaymentGatewayPort $gateway, AuditLog $auditLog): void
    {
        Payment::query()
            ->whereIn('status', self::UNPAID)
            ->where('provider', '!=', 'cod')
            ->whereNotNull('provider_ref')
            ->where('created_at', '>=', now()->subDays(self::LOOKBACK_DAYS))
            ->orderBy('id')
            ->lazyById(100)
            ->each(function (Payment $payment) use ($gateway, $auditLog): void {
                try {
                    $remote = $gateway->fetchStatus((string) $payment->provider_ref);
                } catch (ProviderException $e) {
                    Log::warning('Rekonsiliasi payment dilewati karena provider gagal.', [
                        'payment_id' => $payment->id,
                        'error_code' => $e->errorCode,
                        'retryable' => $e->retryable,
                    ]);

                    return;
                }

                if ($remote->status === PaymentStatus::Paid) {
                    $this->flag($payment->id, $remote, $auditLog);
                }
            });
    }

    private function flag(int $paymentId, GatewayPaymentStatus $remote, AuditLog $auditLog): void
    {
        DB::transaction(function () use ($paymentId, $remote, $auditLog): void {
            $payment = Payment::query()->lockForUpdate()->find($paymentId);

            if ($payment === null
                || ! in_array($payment->status, self::UNPAID, true)
                || ReconciliationItem::query()
                    ->where('payment_id', $payment->id)
                    ->where('status', ReconciliationItem::STATUS_OPEN)
                    ->exists()) {
                return;
            }

            $before = ['status' => $payment->status->value];
            $payment->transitionTo(PaymentStatus::UnderReview);
            $payment->save();

            $reason = $remote->amount === $payment->amount
                ? ReconciliationItem::REASON_PROVIDER_PAID
                : ReconciliationItem::REASON_AMOUNT_MISMATCH;

            ReconciliationItem::query()->create([
                'payment_id' => $payment->id,
                'provider' => $payment->provider,
                'provider_ref' => $payment->provider_ref,
                'reason' => $reason,
                'expected_amount' => $payment->amount,
                'received_amount' => $remote->amount,
                'status' => ReconciliationItem::STATUS_OPEN,
                'notes' => sprintf('Provider melaporkan paid; status internal %s.', $before['status']),
            ]);

            $auditLog->record(
                actorId: null,
                actorRole: 'system',
                action: 'payment.reconciliation_mismatch',
                objectType: 'payment',
                objectId: (string) $payment->id,
                before: $before,
                after: ['status' => $payment->status->value, 'reason' => $reason, 'received_amount' => $remote->amount],
                reason: 'Rekonsiliasi periodik menemukan selisih provider vs internal.',
                reference: $payment->provider_ref,
            );
        }, 3);
    }
}
