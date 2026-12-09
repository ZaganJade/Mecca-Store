<?php

use App\Modules\Order\Domain\Order;
use App\Modules\Payment\Actions\CreatePaymentCharge;
use App\Modules\Payment\Domain\Events\PaymentFailed;
use App\Modules\Payment\Domain\Events\PaymentPaid;
use App\Modules\Payment\Domain\PaymentEvent;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Payment\Domain\ReconciliationItem;
use App\Modules\Payment\Infrastructure\MockPaymentGateway;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

beforeEach(fn () => config(['payment.mock_webhook_secret' => 'test-only-key']));

function mockWebhookHeaders(array $payload, ?int $timestamp = null, ?string $signature = null): array
{
    $timestamp ??= CarbonImmutable::now()->getTimestamp();

    return [
        'X-Mock-Signature' => $signature ?? hash_hmac('sha256', $timestamp.'.'.json_encode($payload, JSON_THROW_ON_ERROR), 'test-only-key'),
        'X-Mock-Timestamp' => (string) $timestamp,
    ];
}

it('AC-6.2 rejects webhook with invalid signature without storing event', function () {
    $payload = [
        'event_id' => 'evt-invalid-sig-001',
        'provider_ref' => 'MOCK-PAY-123456',
        'amount' => 150000,
        'status' => 'paid',
    ];

    $this->postJson(
        route('webhooks.payments.handle', ['provider' => MockPaymentGateway::PROVIDER]),
        $payload,
        mockWebhookHeaders($payload, signature: 'invalid'),
    )->assertStatus(401)
        ->assertJsonPath('error_code', 'signature_invalid');

    expect(PaymentEvent::query()->count())->toBe(0);
});

it('AC-6.2 rejects webhook outside replay window', function () {
    $expiredTimestamp = CarbonImmutable::now()->subMinutes(10)->getTimestamp();

    $payload = [
        'event_id' => 'evt-replay-001',
        'provider_ref' => 'MOCK-PAY-123456',
        'amount' => 150000,
        'status' => 'paid',
    ];

    $this->postJson(
        route('webhooks.payments.handle', ['provider' => MockPaymentGateway::PROVIDER]),
        $payload,
        mockWebhookHeaders($payload, timestamp: $expiredTimestamp),
    )->assertStatus(400)
        ->assertJsonPath('error_code', 'replay_rejected');

    expect(PaymentEvent::query()->count())->toBe(0);
});

it('AC-6.2 marks payment under_review and creates reconciliation item when amount mismatches', function () {
    Event::fake([PaymentPaid::class]);

    $order = Order::factory()->create(['total' => 150000]);
    $payment = app(CreatePaymentCharge::class)->handle($order);

    $payload = [
        'event_id' => 'evt-mismatch-001',
        'provider_ref' => $payment->provider_ref,
        'amount' => 145000,
        'status' => 'paid',
        'occurred_at' => CarbonImmutable::now()->toIso8601String(),
    ];

    $this->postJson(
        route('webhooks.payments.handle', ['provider' => MockPaymentGateway::PROVIDER]),
        $payload,
        mockWebhookHeaders($payload),
    )->assertOk()
        ->assertJsonPath('status', 'accepted');

    $payment->refresh();

    expect($payment->status)->toBe(PaymentStatus::UnderReview);
    expect($payment->paid_at)->toBeNull();

    $this->assertDatabaseHas('reconciliation_items', [
        'payment_id' => $payment->id,
        'reason' => ReconciliationItem::REASON_AMOUNT_MISMATCH,
        'expected_amount' => 150000,
        'received_amount' => 145000,
        'status' => ReconciliationItem::STATUS_OPEN,
    ]);

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'payment.webhook_amount_mismatch',
        'object_type' => 'payment',
        'object_id' => (string) $payment->id,
    ]);

    Event::assertNotDispatched(PaymentPaid::class);
});

it('AC-6.2 creates reconciliation item when webhook provider reference is unknown', function () {
    Event::fake([PaymentPaid::class]);

    $payload = [
        'event_id' => 'evt-unknown-ref-001',
        'provider_ref' => 'MOCK-PAY-NOTFOUND',
        'amount' => 100000,
        'status' => 'paid',
        'occurred_at' => CarbonImmutable::now()->toIso8601String(),
    ];

    $this->postJson(
        route('webhooks.payments.handle', ['provider' => MockPaymentGateway::PROVIDER]),
        $payload,
        mockWebhookHeaders($payload),
    )->assertOk();

    $this->assertDatabaseHas('reconciliation_items', [
        'payment_id' => null,
        'provider_ref' => 'MOCK-PAY-NOTFOUND',
        'reason' => ReconciliationItem::REASON_REFERENCE_NOT_FOUND,
        'received_amount' => 100000,
        'status' => ReconciliationItem::STATUS_OPEN,
    ]);

    Event::assertNotDispatched(PaymentPaid::class);
});

it('AC-6.3 verifies paid webhook once and ignores duplicate provider_event_id', function () {
    Event::fake([PaymentPaid::class]);

    $order = Order::factory()->create(['total' => 250000]);
    $payment = app(CreatePaymentCharge::class)->handle($order);

    $payload = [
        'event_id' => 'evt-paid-unique-001',
        'provider_ref' => $payment->provider_ref,
        'amount' => 250000,
        'status' => 'paid',
        'occurred_at' => CarbonImmutable::now()->toIso8601String(),
    ];

    // Pengiriman pertama -> diproses
    $this->postJson(
        route('webhooks.payments.handle', ['provider' => MockPaymentGateway::PROVIDER]),
        $payload,
        mockWebhookHeaders($payload),
    )->assertOk()
        ->assertJsonPath('status', 'accepted');

    // Pengiriman kedua (duplikat) -> diabaikan tanpa efek ganda
    $this->postJson(
        route('webhooks.payments.handle', ['provider' => MockPaymentGateway::PROVIDER]),
        $payload,
        mockWebhookHeaders($payload),
    )->assertOk()
        ->assertJsonPath('status', 'duplicate_ignored');

    $payment->refresh();

    expect($payment->status)->toBe(PaymentStatus::Paid);
    expect($payment->paid_at)->not->toBeNull();
    expect(PaymentEvent::query()->where('provider_event_id', 'evt-paid-unique-001')->count())->toBe(1);

    Event::assertDispatchedTimes(PaymentPaid::class, 1);
    Event::assertDispatched(PaymentPaid::class, function (PaymentPaid $event) use ($order): bool {
        return $event->eventId === 'evt-paid-unique-001'
            && $event->orderId === $order->id
            && $event->amount === 250000;
    });
});

it('AC-6.3 dispatches PaymentFailed when failed webhook is verified', function () {
    Event::fake([PaymentFailed::class]);

    $order = Order::factory()->create(['total' => 180000]);
    $payment = app(CreatePaymentCharge::class)->handle($order);

    $payload = [
        'event_id' => 'evt-failed-001',
        'provider_ref' => $payment->provider_ref,
        'amount' => 180000,
        'status' => 'failed',
        'occurred_at' => CarbonImmutable::now()->toIso8601String(),
    ];

    $this->postJson(
        route('webhooks.payments.handle', ['provider' => MockPaymentGateway::PROVIDER]),
        $payload,
        mockWebhookHeaders($payload),
    )->assertOk();

    $payment->refresh();

    expect($payment->status)->toBe(PaymentStatus::Failed);
    Event::assertDispatchedTimes(PaymentFailed::class, 1);
});

it('recovers a previously saved event which has not been processed', function () {
    Event::fake([PaymentPaid::class]);
    $payment = app(CreatePaymentCharge::class)->handle(Order::factory()->create(['total' => 150_000]));
    $payload = [
        'event_id' => 'persisted-event', 'provider_ref' => $payment->provider_ref,
        'amount' => 150_000, 'status' => 'paid', 'occurred_at' => CarbonImmutable::now()->toIso8601String(),
    ];
    $event = PaymentEvent::query()->create([
        'provider' => 'mock', 'provider_event_id' => $payload['event_id'],
        'provider_ref' => $payment->provider_ref, 'event_type' => 'paid', 'amount' => 150_000,
        'occurred_at' => $payload['occurred_at'], 'payload' => $payload, 'status' => PaymentEvent::STATUS_RECEIVED,
    ]);

    $this->postJson(route('webhooks.payments.handle', ['provider' => 'mock']), $payload, mockWebhookHeaders($payload))
        ->assertOk()->assertJsonPath('payment_event_id', $event->id);

    $this->assertDatabaseCount('payment_events', 1);
    expect($event->fresh()->status)->toBe(PaymentEvent::STATUS_PROCESSED);
    Event::assertDispatchedTimes(PaymentPaid::class, 1);
});
