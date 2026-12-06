<?php

use App\Modules\Payment\Contracts\Data\CreateChargeRequest;
use App\Modules\Payment\Contracts\Data\RefundRequest;
use App\Modules\Payment\Domain\Exceptions\InvalidPaymentTransition;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Payment\Domain\PaymentTransition;
use App\Modules\Payment\Infrastructure\MockPaymentGateway;
use App\Support\ProviderException;
use Carbon\CarbonImmutable;

it('allows every valid transition defined in FSD 5.3.3', function (PaymentStatus $from, PaymentStatus $to) {
    expect(PaymentTransition::canTransition($from, $to))->toBeTrue();

    PaymentTransition::assertAllowed($from, $to);
})->with([
    'initiated -> pending' => [PaymentStatus::Initiated, PaymentStatus::Pending],
    'initiated -> failed' => [PaymentStatus::Initiated, PaymentStatus::Failed],
    'initiated -> expired' => [PaymentStatus::Initiated, PaymentStatus::Expired],
    'initiated -> cancelled' => [PaymentStatus::Initiated, PaymentStatus::Cancelled],
    'pending -> paid' => [PaymentStatus::Pending, PaymentStatus::Paid],
    'pending -> failed' => [PaymentStatus::Pending, PaymentStatus::Failed],
    'pending -> expired' => [PaymentStatus::Pending, PaymentStatus::Expired],
    'pending -> cancelled' => [PaymentStatus::Pending, PaymentStatus::Cancelled],
    'pending -> under_review' => [PaymentStatus::Pending, PaymentStatus::UnderReview],
    'under_review -> paid' => [PaymentStatus::UnderReview, PaymentStatus::Paid],
    'under_review -> failed' => [PaymentStatus::UnderReview, PaymentStatus::Failed],
    'under_review -> expired' => [PaymentStatus::UnderReview, PaymentStatus::Expired],
    'under_review -> cancelled' => [PaymentStatus::UnderReview, PaymentStatus::Cancelled],
    'under_review -> refunded' => [PaymentStatus::UnderReview, PaymentStatus::Refunded],
    'expired -> under_review (late payment)' => [PaymentStatus::Expired, PaymentStatus::UnderReview],
    'cancelled -> under_review (late payment)' => [PaymentStatus::Cancelled, PaymentStatus::UnderReview],
    'failed -> under_review' => [PaymentStatus::Failed, PaymentStatus::UnderReview],
    'paid -> partially_refunded' => [PaymentStatus::Paid, PaymentStatus::PartiallyRefunded],
    'paid -> refunded' => [PaymentStatus::Paid, PaymentStatus::Refunded],
    'partially_refunded -> partially_refunded' => [PaymentStatus::PartiallyRefunded, PaymentStatus::PartiallyRefunded],
    'partially_refunded -> refunded' => [PaymentStatus::PartiallyRefunded, PaymentStatus::Refunded],
]);

it('rejects every invalid payment transition server-side', function () {
    $all = PaymentStatus::cases();

    foreach ($all as $from) {
        $allowed = PaymentTransition::allowedTargets($from);

        foreach ($all as $to) {
            if (in_array($to, $allowed, true)) {
                continue;
            }

            expect(PaymentTransition::canTransition($from, $to))->toBeFalse();
            expect(fn () => PaymentTransition::assertAllowed($from, $to))
                ->toThrow(InvalidPaymentTransition::class);
        }
    }
});

it('handles deterministic mock gateway scenarios for webhook verification, fetchStatus, and idempotent refund', function () {
    $gateway = new MockPaymentGateway('test-only-key');

    // 1. Sukses & idempotency key sama mengembalikan referensi sama
    $request = new CreateChargeRequest(
        orderNumber: 'ORD-2026-0001',
        amount: 150000,
        method: 'virtual_account',
        customerEmail: 'customer@meccastore.test',
        expiresAt: CarbonImmutable::now()->addHour(),
        idempotencyKey: 'idem-unit-1',
    );
    $charge1 = $gateway->createCharge($request);
    $charge2 = $gateway->createCharge($request);

    expect($charge1->providerRef)->toBe($charge2->providerRef);
    expect($gateway->fetchStatus($charge1->providerRef)->status)->toBe(PaymentStatus::Pending);

    // 2. Signature invalid ditolak
    expect(fn () => $gateway->verifyWebhook('{}', [
        'X-Mock-Signature' => 'invalid',
        'X-Mock-Timestamp' => (string) CarbonImmutable::now()->getTimestamp(),
    ]))->toThrow(ProviderException::class);

    // 3. Replay window > 5 menit ditolak
    expect(fn () => $gateway->verifyWebhook('{}', [
        'X-Mock-Signature' => 'valid-sig',
        'X-Mock-Timestamp' => (string) CarbonImmutable::now()->subMinutes(6)->getTimestamp(),
    ]))->toThrow(ProviderException::class);

    // 4. Webhook valid mengubah status mock yang dibaca fetchStatus
    $payload = json_encode([
        'event_id' => 'evt-001',
        'provider_ref' => $charge1->providerRef,
        'status' => 'paid',
        'amount' => 150000,
        'occurred_at' => CarbonImmutable::now()->toIso8601String(),
    ], JSON_THROW_ON_ERROR);

    $timestamp = (string) CarbonImmutable::now()->getTimestamp();
    $event = $gateway->verifyWebhook($payload, [
        'X-Mock-Signature' => hash_hmac('sha256', $timestamp.'.'.$payload, 'test-only-key'),
        'X-Mock-Timestamp' => $timestamp,
    ]);

    expect($event->status)->toBe(PaymentStatus::Paid);
    expect($gateway->fetchStatus($charge1->providerRef)->status)->toBe(PaymentStatus::Paid);

    // 5. Refund idempotent untuk idempotencyKey sama
    $refundReq = new RefundRequest(
        providerRef: $charge1->providerRef,
        amount: 50000,
        reason: 'Retur disetujui',
        idempotencyKey: 'ref-unit-1',
    );
    $refund1 = $gateway->refund($refundReq);
    $refund2 = $gateway->refund($refundReq);

    expect($refund1->status)->toBe('succeeded');
    expect($refund1->providerRefundRef)->toBe($refund2->providerRefundRef);
});
