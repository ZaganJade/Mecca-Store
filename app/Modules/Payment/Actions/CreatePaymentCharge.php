<?php

namespace App\Modules\Payment\Actions;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Order\Domain\Order;
use App\Modules\Payment\Contracts\Data\CreateChargeRequest;
use App\Modules\Payment\Contracts\PaymentGatewayPort;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Payment\Infrastructure\MockPaymentGateway;
use App\Support\ProviderException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

final class CreatePaymentCharge
{
    public function __construct(
        private readonly PaymentGatewayPort $gateway,
        private readonly Settings $settings,
        private readonly AuditLog $auditLog,
    ) {}

    public function handle(
        Order $order,
        ?int $actorId = null,
        ?string $actorRole = null,
        ?string $ipAddress = null,
        ?string $idempotencyKey = null,
    ): Payment {
        $baselineTransactionLevel = app()->runningUnitTests() ? 1 : 0;

        if (DB::transactionLevel() > $baselineTransactionLevel) {
            throw new LogicException('CreatePaymentCharge harus dipanggil di luar transaksi database (ARC-P02).');
        }

        // Jika sudah ada payment aktif (pending/paid/under_review), kembalikan langsung.
        $existing = Payment::query()
            ->where('order_id', $order->id)
            ->whereIn('status', [
                PaymentStatus::Pending->value,
                PaymentStatus::Paid->value,
                PaymentStatus::UnderReview->value,
            ])
            ->latest('id')
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $key = $idempotencyKey ?? sprintf('pay-%s-%s', $order->order_number, Str::ulid()->toBase32());
        $expiryMinutes = (int) ($this->settings->get('payment.expiry_minutes', 60) ?? 60);
        $expiresAt = $order->expires_at ?? CarbonImmutable::now()->addMinutes(max(1, $expiryMinutes));

        // 1. Catat payment berstatus initiated di transaksi singkat.
        /** @var Payment $payment */
        $payment = DB::transaction(function () use ($order, $key, $expiresAt): Payment {
            return Payment::query()->create([
                'order_id' => $order->id,
                'provider' => MockPaymentGateway::PROVIDER,
                'method' => $order->payment_method->value,
                'status' => PaymentStatus::Initiated,
                'amount' => $order->total,
                'refunded_amount' => 0,
                'idempotency_key' => $key,
                'expires_at' => $expiresAt,
            ]);
        });

        // 2. Panggil provider di LUAR transaksi database (ARC-P02).
        try {
            $result = $this->gateway->createCharge(new CreateChargeRequest(
                orderNumber: $order->order_number,
                amount: $order->total,
                method: $order->payment_method->value,
                customerEmail: $order->customer_email,
                expiresAt: $expiresAt,
                idempotencyKey: $key,
            ));
        } catch (ProviderException $e) {
            /** @var Payment $failedPayment */
            $failedPayment = DB::transaction(function () use ($payment, $e, $actorId, $actorRole, $ipAddress, $order): Payment {
                /** @var Payment $locked */
                $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
                $before = ['status' => $locked->status->value];

                $locked->transitionTo(PaymentStatus::Failed, $e->getMessage());
                $locked->save();

                $this->auditLog->record(
                    actorId: $actorId,
                    actorRole: $actorRole,
                    action: 'payment.charge_failed',
                    objectType: 'payment',
                    objectId: (string) $locked->id,
                    before: $before,
                    after: [
                        'status' => $locked->status->value,
                        'error_code' => $e->errorCode,
                    ],
                    reason: $e->getMessage(),
                    ipAddress: $ipAddress,
                    reference: $order->order_number,
                );

                return $locked;
            });

            return $failedPayment;
        }

        // 3. Simpan hasil charge & transisikan status secara atomic.
        /** @var Payment $updatedPayment */
        $updatedPayment = DB::transaction(function () use ($payment, $result, $actorId, $actorRole, $ipAddress, $order): Payment {
            /** @var Payment $locked */
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $before = ['status' => $locked->status->value];

            $targetStatus = $result->expiresAt->isPast()
                ? PaymentStatus::Expired
                : PaymentStatus::Pending;

            $locked->provider = $result->provider;
            $locked->provider_ref = $result->providerRef;
            $locked->payment_url = $result->paymentUrl;
            $locked->instructions = $result->instructions;
            $locked->expires_at = $result->expiresAt;
            $locked->transitionTo($targetStatus);
            $locked->save();

            $this->auditLog->record(
                actorId: $actorId,
                actorRole: $actorRole,
                action: 'payment.charge_created',
                objectType: 'payment',
                objectId: (string) $locked->id,
                before: $before,
                after: [
                    'status' => $locked->status->value,
                    'provider' => $locked->provider,
                    'provider_ref' => $locked->provider_ref,
                    'amount' => $locked->amount,
                ],
                reason: null,
                ipAddress: $ipAddress,
                reference: $order->order_number,
            );

            return $locked;
        });

        return $updatedPayment;
    }
}
