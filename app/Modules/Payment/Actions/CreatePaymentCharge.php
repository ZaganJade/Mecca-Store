<?php

namespace App\Modules\Payment\Actions;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Order\Contracts\PaymentOrderLookup;
use App\Modules\Order\Domain\Order;
use App\Modules\Payment\Contracts\Data\CreateChargeRequest;
use App\Modules\Payment\Contracts\PaymentGatewayPort;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Payment\Infrastructure\MockPaymentGateway;
use App\Support\ProviderException;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

final class CreatePaymentCharge
{
    public function __construct(
        private readonly PaymentGatewayPort $gateway,
        private readonly Settings $settings,
        private readonly AuditLog $auditLog,
        private readonly PaymentOrderLookup $orders,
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

        // The order row exists even when there is no payment row to lock yet.
        [$payment, $snapshot] = DB::transaction(function () use ($order, $idempotencyKey): array {
            $snapshot = $this->orders->find($order->id, forUpdate: true);
            if ($snapshot === null || ! $snapshot->canStartOnlinePayment()) {
                throw new DomainException('Order ini tidak dapat menerima pembayaran online.');
            }

            $payment = Payment::query()
                ->where('order_id', $snapshot->id)
                ->whereIn('status', [PaymentStatus::Initiated, PaymentStatus::Pending, PaymentStatus::Paid,
                    PaymentStatus::UnderReview, PaymentStatus::PartiallyRefunded, PaymentStatus::Refunded])
                ->latest('id')->lockForUpdate()->first();

            $payment ??= Payment::query()->create([
                'order_id' => $snapshot->id,
                'provider' => MockPaymentGateway::PROVIDER,
                'method' => $snapshot->method->value,
                'status' => PaymentStatus::Initiated,
                'amount' => $snapshot->total,
                'refunded_amount' => 0,
                'idempotency_key' => $idempotencyKey ?? sprintf('pay-%s-%s', $snapshot->number, Str::ulid()->toBase32()),
                'expires_at' => $snapshot->expiresAt ?? CarbonImmutable::now()->addMinutes(max(1, (int) $this->settings->get('checkout.online_payment_expiry_minutes', 60))),
            ]);

            return [$payment, $snapshot];
        });

        if ($payment->status !== PaymentStatus::Initiated) {
            return $payment;
        }

        // The provider must deduplicate concurrent/retried calls with this persisted key.
        try {
            $result = $this->gateway->createCharge(new CreateChargeRequest(
                orderNumber: $snapshot->number,
                amount: $payment->amount,
                method: $payment->method,
                customerEmail: $snapshot->email,
                expiresAt: $payment->expires_at ?? throw new LogicException('Payment attempt lacks an expiry.'),
                idempotencyKey: $payment->idempotency_key,
            ));
        } catch (ProviderException $failure) {
            return DB::transaction(function () use ($payment, $snapshot, $failure, $actorId, $actorRole, $ipAddress): Payment {
                $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
                if ($locked->status !== PaymentStatus::Initiated) {
                    return $locked;
                }

                if ($failure->retryable) {
                    $locked->failure_reason = 'Provider belum mengonfirmasi charge. Coba lagi dengan percobaan yang sama.';
                } else {
                    $locked->transitionTo(PaymentStatus::Failed, 'Provider menolak pembuatan charge.');
                }
                $locked->save();
                $this->auditLog->record(
                    actorId: $actorId, actorRole: $actorRole,
                    action: $failure->retryable ? 'payment.charge_retryable' : 'payment.charge_failed',
                    objectType: 'payment', objectId: (string) $locked->id,
                    before: ['status' => PaymentStatus::Initiated->value],
                    after: ['status' => $locked->status->value, 'error_code' => $failure->errorCode],
                    reason: $locked->failure_reason, ipAddress: $ipAddress, reference: $snapshot->number,
                );

                return $locked;
            });
        }

        return DB::transaction(function () use ($payment, $snapshot, $result, $actorId, $actorRole, $ipAddress): Payment {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($locked->status !== PaymentStatus::Initiated) {
                return $locked;
            }

            $expiresAt = $locked->expires_at !== null && $locked->expires_at->lessThan($result->expiresAt)
                ? $locked->expires_at : $result->expiresAt;
            $locked->provider = $result->provider;
            $locked->provider_ref = $result->providerRef;
            $locked->payment_url = $result->paymentUrl;
            $locked->instructions = $result->instructions;
            $locked->expires_at = $expiresAt;
            $locked->failure_reason = null;
            $locked->transitionTo($expiresAt->isFuture() ? PaymentStatus::Pending : PaymentStatus::Expired);
            $locked->save();
            $this->auditLog->record(
                actorId: $actorId, actorRole: $actorRole, action: 'payment.charge_created',
                objectType: 'payment', objectId: (string) $locked->id,
                before: ['status' => PaymentStatus::Initiated->value],
                after: ['status' => $locked->status->value, 'provider' => $locked->provider, 'provider_ref' => $locked->provider_ref, 'amount' => $locked->amount],
                reason: null, ipAddress: $ipAddress, reference: $snapshot->number,
            );

            return $locked;
        });
    }
}
