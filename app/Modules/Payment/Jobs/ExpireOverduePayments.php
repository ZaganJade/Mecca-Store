<?php

namespace App\Modules\Payment\Jobs;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Payment\Domain\Events\PaymentExpired;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menandai payment online yang lewat `expires_at` sebagai expired dan
 * mendispatch `PaymentExpired` (FSD 5.3.3, T-O04, AC-6.6).
 *
 * Idempotent lewat guard status di bawah lock: eksekusi ulang tidak
 * mengubah apa pun dan tidak mengirim event kedua. Payment COD tidak
 * punya `expires_at` sehingga tidak tersentuh.
 */
final class ExpireOverduePayments implements ShouldQueue
{
    use Queueable;

    private const REASON = 'Batas waktu pembayaran terlewati.';

    public function handle(AuditLog $auditLog): void
    {
        Payment::query()
            ->whereIn('status', [PaymentStatus::Initiated, PaymentStatus::Pending])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->lazyById(100)
            ->each(fn (Payment $candidate) => $this->expire($candidate->id, $auditLog));
    }

    private function expire(int $paymentId, AuditLog $auditLog): void
    {
        DB::transaction(function () use ($paymentId, $auditLog): void {
            $payment = Payment::query()->lockForUpdate()->find($paymentId);

            if ($payment === null
                || ! in_array($payment->status, [PaymentStatus::Initiated, PaymentStatus::Pending], true)
                || $payment->expires_at === null
                || $payment->expires_at->isFuture()) {
                return;
            }

            $before = ['status' => $payment->status->value];
            $payment->transitionTo(PaymentStatus::Expired, self::REASON);
            $payment->save();

            $auditLog->record(
                actorId: null,
                actorRole: 'system',
                action: 'payment.expired',
                objectType: 'payment',
                objectId: (string) $payment->id,
                before: $before,
                after: ['status' => $payment->status->value],
                reason: self::REASON,
                reference: $payment->provider_ref,
            );

            PaymentExpired::dispatch(
                eventId: (string) Str::ulid(),
                orderId: $payment->order_id,
                amount: $payment->amount,
                occurredAt: CarbonImmutable::now(),
            );
        }, 3);
    }
}
