<?php

use App\Models\User;
use App\Modules\Notification\Contracts\EmailPort;
use App\Modules\Notification\Domain\EmailMessage;
use App\Modules\Notification\Domain\NotificationDelivery;
use App\Modules\Notification\Infrastructure\OrderEmailNotifier;
use App\Modules\Notification\Infrastructure\TemplatedEmail;
use App\Modules\Notification\Listeners\SendShipmentStatusNotification;
use App\Modules\Order\Actions\OpenOrder;
use App\Modules\Order\Contracts\OrderCancellations;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Events\OrderPlaced;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Payment\Domain\Events\PaymentPaid;
use App\Modules\Shipping\Domain\Events\ShipmentStatusChanged;
use App\Modules\Shipping\Domain\ShipmentStatus;
use App\Support\ProviderException;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

// Story 7.4 — Notifikasi Email Order (AC-7.7)

beforeEach(fn () => Mail::fake());

function placeOrderForEmail(string $email = 'pelanggan@example.test', ?int $customerId = null): Order
{
    return app(OpenOrder::class)->handle([
        'customer_id' => $customerId,
        'customer_name' => 'Sari Wulandari',
        'customer_email' => $email,
        'payment_method' => PaymentMethod::Online,
        'subtotal' => 620_000,
        'shipping_fee' => 18_000,
        'total' => 638_000,
        'expires_at' => now()->addHour(),
    ], [[
        'sku' => 'BRK-CRM',
        'product_name' => 'Blus Rajut Kapsul',
        'variant_label' => 'Cream',
        'quantity' => 1,
        'unit_price' => 620_000,
        'line_total' => 620_000,
    ]]);
}

it('AC-7.7 emails the customer when an order is placed', function () {
    $order = placeOrderForEmail();

    Mail::assertSent(TemplatedEmail::class, function (TemplatedEmail $mail) use ($order) {
        return $mail->hasTo('pelanggan@example.test')
            && $mail->template === 'order.placed'
            && $mail->subjectLine === "Order {$order->order_number} diterima"
            && $mail->payload['invoiceNumber'] === $order->invoice_number
            && $mail->payload['total'] === 'Rp638.000';
    });

    expect(NotificationDelivery::query()->sole())
        ->status->toBe('sent')
        ->template->toBe('order.placed')
        ->object_id->toBe($order->order_number);
});

it('AC-7.7 renders the order email templates', function (string $template) {
    $order = placeOrderForEmail(customerId: User::factory()->create()->id);

    $html = (new TemplatedEmail($template, 'Subjek', [
        'customerName' => $order->customer_name,
        'orderNumber' => $order->order_number,
        'invoiceNumber' => $order->invoice_number,
        'total' => 'Rp638.000',
        'expiresAt' => '03 Des 2026, 21.00',
        'items' => [['name' => 'Blus Rajut Kapsul', 'variant' => 'Cream', 'quantity' => 1]],
        'url' => route('orders.show', $order),
    ]))->render();

    expect($html)->toContain($order->order_number)->toContain('Danis Boutique');
})->with(['order.placed', 'order.paid', 'order.cancelled']);

it('AC-7.7 emails the customer when the payment is verified', function () {
    $order = placeOrderForEmail();
    Mail::fake();

    event(new PaymentPaid((string) Str::ulid(), $order->id, $order->total, now()));

    Mail::assertSent(TemplatedEmail::class, fn (TemplatedEmail $mail) => $mail->template === 'order.paid'
        && $mail->subjectLine === "Pembayaran order {$order->order_number} diterima");
});

it('AC-7.7 emails the customer when an order is cancelled', function () {
    $customer = User::factory()->create();
    $order = placeOrderForEmail($customer->email, $customer->id);
    Mail::fake();

    app(OrderCancellations::class)->cancel($order->id, Actor::customer($customer->id), 'Salah ukuran');

    Mail::assertSent(TemplatedEmail::class, fn (TemplatedEmail $mail) => $mail->template === 'order.cancelled'
        && $mail->hasTo($customer->email)
        && $mail->payload['url'] === route('orders.show', $order));
});

it('AC-7.7 sends once per event_id even when the event is delivered twice', function () {
    $order = placeOrderForEmail();
    Mail::fake();

    $event = new OrderPlaced('01JDUPLICATEEVENTID0000000', $order->id, $order->order_number, now());
    event($event);
    event($event);

    Mail::assertSentCount(1);
    expect(NotificationDelivery::query()->where('event_id', '01JDUPLICATEEVENTID0000000')->count())->toBe(1);
});

it('keeps a second worker from sending while the same event is being processed', function () {
    config(['cache.default' => 'database']);

    $order = placeOrderForEmail();
    $eventId = (string) Str::ulid();

    $attempts = 0;
    $email = Mockery::mock(EmailPort::class);
    $email->shouldReceive('send')->andReturnUsing(function (EmailMessage $message) use ($order, $eventId, &$attempts): string {
        if (++$attempts === 1) {
            expect($message->idempotencyKey)->toBe($eventId);
            expect(fn () => app(OrderEmailNotifier::class)->notify($eventId, $order->id, 'order.placed'))
                ->toThrow(LockTimeoutException::class);
        }

        return 'fake-message-id';
    });

    app()->instance(EmailPort::class, $email);
    app(OrderEmailNotifier::class)->notify($eventId, $order->id, 'order.placed');
    app(OrderEmailNotifier::class)->notify($eventId, $order->id, 'order.placed');

    expect($attempts)->toBe(1)
        ->and(NotificationDelivery::query()->where('event_id', $eventId)->sole())
        ->status->toBe('sent')
        ->message_id->toBe('fake-message-id');
});

it('retries a delivery after a retryable provider failure', function () {
    $order = placeOrderForEmail();
    $eventId = (string) Str::ulid();
    $email = Mockery::mock(EmailPort::class);
    $email->shouldReceive('send')->once()->ordered()->andThrow(new ProviderException('email_unavailable', retryable: true));
    $email->shouldReceive('send')->once()->ordered()->andReturn('fake-message-id');

    app()->instance(EmailPort::class, $email);
    $notifier = app(OrderEmailNotifier::class);

    expect(fn () => $notifier->notify($eventId, $order->id, 'order.placed'))
        ->toThrow(ProviderException::class);
    $this->assertDatabaseHas('notification_deliveries', [
        'event_id' => $eventId,
        'status' => 'failed',
        'error_code' => 'email_unavailable',
    ]);

    $notifier->notify($eventId, $order->id, 'order.placed');

    $this->assertDatabaseHas('notification_deliveries', [
        'event_id' => $eventId,
        'status' => 'sent',
        'message_id' => 'fake-message-id',
        'error_code' => null,
    ]);
});

it('AC-7.7 records a failed delivery from the mock without breaking the order', function () {
    $order = placeOrderForEmail('fail@example.test');

    Mail::assertNothingSent();
    expect($order->exists)->toBeTrue()
        ->and(NotificationDelivery::query()->sole())
        ->status->toBe('failed')
        ->error_code->toBe('email_rejected');
});

it('AC-7.7 links guest emails to a signed confirmation page', function () {
    placeOrderForEmail();

    Mail::assertSent(TemplatedEmail::class, fn (TemplatedEmail $mail) => str_contains($mail->payload['url'], 'signature='));
});

it('emails shipment status changes with a shipment-specific template and tracking link', function () {
    $customer = User::factory()->create();
    $order = placeOrderForEmail($customer->email, $customer->id);
    $event = new ShipmentStatusChanged(
        eventId: 'shipment-email-event-1',
        shipmentId: 1,
        orderId: $order->id,
        fromStatus: ShipmentStatus::InTransit->value,
        toStatus: ShipmentStatus::Delivered->value,
        reason: 'Paket diterima.',
        occurredAt: CarbonImmutable::now(),
    );

    app(SendShipmentStatusNotification::class)->handle($event);

    Mail::assertSent(TemplatedEmail::class, fn (TemplatedEmail $mail): bool => $mail->hasTo($customer->email)
        && $mail->template === 'shipment.status_changed'
        && $mail->subjectLine === "Status pengiriman order {$order->order_number} diperbarui"
        && $mail->payload['shipmentStatusLabel'] === ShipmentStatus::Delivered->label()
        && $mail->payload['url'] === route('orders.tracking.show', $order));
});

it('renders the shipment status email template', function () {
    $html = (new TemplatedEmail('shipment.status_changed', 'Status shipment', [
        'customerName' => 'Sari Wulandari',
        'orderNumber' => 'ORD-SHIP-1',
        'shipmentStatusLabel' => 'Dalam perjalanan',
        'shipmentReason' => 'Paket sudah tiba di hub.',
        'url' => 'https://example.test/tracking',
    ]))->render();

    expect($html)->toContain('ORD-SHIP-1')
        ->and($html)->toContain('Dalam perjalanan')
        ->and($html)->toContain('Paket sudah tiba di hub.');
});
