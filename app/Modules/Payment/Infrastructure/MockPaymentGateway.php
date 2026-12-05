<?php

namespace App\Modules\Payment\Infrastructure;

use App\Modules\Payment\Contracts\Data\ChargeResult;
use App\Modules\Payment\Contracts\Data\CreateChargeRequest;
use App\Modules\Payment\Contracts\Data\GatewayPaymentStatus;
use App\Modules\Payment\Contracts\Data\RefundRequest;
use App\Modules\Payment\Contracts\Data\RefundResult;
use App\Modules\Payment\Contracts\Data\WebhookEvent;
use App\Modules\Payment\Contracts\PaymentGatewayPort;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Support\ProviderException;
use Carbon\CarbonImmutable;

final class MockPaymentGateway implements PaymentGatewayPort
{
    public const PROVIDER = 'mock';

    public const REPLAY_WINDOW_SECONDS = 300;

    /** @var array<string, ChargeResult> */
    private array $chargesByIdempotencyKey = [];

    /** @var array<string, GatewayPaymentStatus> */
    private array $statusesByProviderRef = [];

    /** @var array<string, RefundResult> */
    private array $refundsByIdempotencyKey = [];

    public function createCharge(CreateChargeRequest $request): ChargeResult
    {
        if (isset($this->chargesByIdempotencyKey[$request->idempotencyKey])) {
            return $this->chargesByIdempotencyKey[$request->idempotencyKey];
        }

        // Skenario AD-11: nominal berakhir ...01 => gagal dari provider
        if ($request->amount % 100 === 1) {
            throw new ProviderException(
                message: 'Simulasi kegagalan pembuatan charge pada mock payment gateway.',
                errorCode: 'charge_failed',
                retryable: false,
            );
        }

        $providerRef = 'MOCK-PAY-'.strtoupper(substr(hash('sha256', $request->idempotencyKey), 0, 12));
        $isExpiredScenario = $request->amount % 100 === 2;
        $expiresAt = $isExpiredScenario ? CarbonImmutable::now()->subMinute() : $request->expiresAt;

        $result = new ChargeResult(
            provider: self::PROVIDER,
            providerRef: $providerRef,
            paymentUrl: '/payments/mock/'.$providerRef,
            instructions: [
                'channel' => $request->method,
                'virtual_account' => '8808'.substr(preg_replace('/\D+/', '', $request->orderNumber) ?: '00000001', -8),
                'reference' => $providerRef,
                'amount' => $request->amount,
                'note' => 'Simulasi instruksi pembayaran (driver mock, tanpa panggilan provider asli).',
            ],
            expiresAt: $expiresAt,
        );

        $this->chargesByIdempotencyKey[$request->idempotencyKey] = $result;
        $this->statusesByProviderRef[$providerRef] = new GatewayPaymentStatus(
            providerRef: $providerRef,
            status: $isExpiredScenario ? PaymentStatus::Expired : PaymentStatus::Pending,
            amount: $request->amount,
            paidAt: null,
        );

        return $result;
    }

    /**
     * @param  array<string, string|list<string>|null>  $headers
     */
    public function verifyWebhook(string $rawBody, array $headers): WebhookEvent
    {
        $normalizedHeaders = [];
        foreach ($headers as $key => $value) {
            $normalizedHeaders[strtolower($key)] = is_array($value) ? (string) ($value[0] ?? '') : (string) ($value ?? '');
        }

        $signature = $normalizedHeaders['x-mock-signature'] ?? '';
        if ($signature === '' || $signature === 'invalid') {
            throw new ProviderException(
                message: 'Signature webhook mock tidak valid.',
                errorCode: 'signature_invalid',
                retryable: false,
            );
        }

        $timestampRaw = $normalizedHeaders['x-mock-timestamp'] ?? '';
        $timestamp = is_numeric($timestampRaw) ? (int) $timestampRaw : 0;
        if ($timestamp <= 0 || abs(CarbonImmutable::now()->getTimestamp() - $timestamp) > self::REPLAY_WINDOW_SECONDS) {
            throw new ProviderException(
                message: 'Timestamp webhook melewati replay window 5 menit.',
                errorCode: 'replay_rejected',
                retryable: false,
            );
        }

        /** @var array<string, mixed>|null $payload */
        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            throw new ProviderException(
                message: 'Payload webhook bukan JSON yang valid.',
                errorCode: 'invalid_payload',
                retryable: false,
            );
        }

        $providerRef = (string) ($payload['provider_ref'] ?? '');
        $providerEventId = (string) ($payload['event_id'] ?? '');
        $amount = (int) ($payload['amount'] ?? 0);
        $rawStatus = (string) ($payload['status'] ?? 'pending');
        $occurredAt = isset($payload['occurred_at']) && is_string($payload['occurred_at'])
            ? CarbonImmutable::parse($payload['occurred_at'])
            : CarbonImmutable::now();

        $status = $this->mapProviderStatus($rawStatus);

        if ($providerRef !== '') {
            $this->statusesByProviderRef[$providerRef] = new GatewayPaymentStatus(
                providerRef: $providerRef,
                status: $status,
                amount: $amount,
                paidAt: $status === PaymentStatus::Paid ? $occurredAt : null,
            );
        }

        return new WebhookEvent(
            provider: self::PROVIDER,
            providerEventId: $providerEventId,
            providerRef: $providerRef,
            status: $status,
            amount: $amount,
            occurredAt: $occurredAt,
        );
    }

    public function fetchStatus(string $providerRef): GatewayPaymentStatus
    {
        if (! isset($this->statusesByProviderRef[$providerRef])) {
            throw new ProviderException(
                message: "Referensi payment mock [{$providerRef}] tidak ditemukan.",
                errorCode: 'not_found',
                retryable: false,
            );
        }

        return $this->statusesByProviderRef[$providerRef];
    }

    public function refund(RefundRequest $request): RefundResult
    {
        if (isset($this->refundsByIdempotencyKey[$request->idempotencyKey])) {
            return $this->refundsByIdempotencyKey[$request->idempotencyKey];
        }

        $status = $request->amount % 100 === 1 ? 'failed' : 'succeeded';
        $result = new RefundResult(
            providerRefundRef: 'MOCK-REF-'.strtoupper(substr(hash('sha256', $request->idempotencyKey), 0, 12)),
            status: $status,
        );

        $this->refundsByIdempotencyKey[$request->idempotencyKey] = $result;

        return $result;
    }

    public function setMockStatus(string $providerRef, PaymentStatus $status, int $amount, ?CarbonImmutable $paidAt = null): void
    {
        $this->statusesByProviderRef[$providerRef] = new GatewayPaymentStatus(
            providerRef: $providerRef,
            status: $status,
            amount: $amount,
            paidAt: $paidAt,
        );
    }

    public function reset(): void
    {
        $this->chargesByIdempotencyKey = [];
        $this->statusesByProviderRef = [];
        $this->refundsByIdempotencyKey = [];
    }

    private function mapProviderStatus(string $rawStatus): PaymentStatus
    {
        return match (strtolower($rawStatus)) {
            'paid', 'settlement', 'capture', 'succeeded' => PaymentStatus::Paid,
            'failed', 'deny', 'failure' => PaymentStatus::Failed,
            'expired', 'expire' => PaymentStatus::Expired,
            'cancelled', 'cancel' => PaymentStatus::Cancelled,
            'under_review' => PaymentStatus::UnderReview,
            'partially_refunded' => PaymentStatus::PartiallyRefunded,
            'refunded' => PaymentStatus::Refunded,
            default => PaymentStatus::Pending,
        };
    }
}
