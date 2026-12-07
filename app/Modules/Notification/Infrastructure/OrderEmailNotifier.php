<?php

namespace App\Modules\Notification\Infrastructure;

use App\Modules\Notification\Contracts\EmailPort;
use App\Modules\Notification\Domain\EmailMessage;
use App\Modules\Notification\Domain\NotificationDelivery;
use App\Modules\Order\Domain\Order;
use App\Support\JakartaTime;
use App\Support\ProviderException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;

/**
 * Mengirim email peristiwa order dan shipment (FR-021) sekali per event_id.
 *
 * Membaca order hanya untuk isi email; tidak mengubah status order.
 */
final class OrderEmailNotifier
{
    public const JOB_TIMEOUT_SECONDS = 60;

    public const RETRY_BACKOFF_SECONDS = 75;

    private const SUBJECTS = [
        'order.placed' => 'Order %s diterima',
        'order.paid' => 'Pembayaran order %s diterima',
        'order.cancelled' => 'Order %s dibatalkan',
        'shipment.status_changed' => 'Status pengiriman order %s diperbarui',
    ];

    public function __construct(private readonly EmailPort $email) {}

    /**
     * @param  array<string, mixed>  $context
     */
    public function notify(string $eventId, int $orderId, string $template, array $context = []): void
    {
        // Lock tetap aktif sampai setelah timeout job dan habis sebelum retry_after default (90 detik).
        $lock = Cache::lock("notifications:order-email:{$eventId}", self::RETRY_BACKOFF_SECONDS);

        if (! $lock->get()) {
            throw new LockTimeoutException('Pengiriman email untuk event ini sedang berjalan.');
        }

        try {
            $this->deliver($eventId, $orderId, $template, $context);
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function deliver(string $eventId, int $orderId, string $template, array $context): void
    {
        if (NotificationDelivery::query()->where('event_id', $eventId)->where('status', 'sent')->exists()) {
            return;
        }

        $order = Order::query()->with('items')->find($orderId);

        if ($order === null) {
            return;
        }

        try {
            $delivery = NotificationDelivery::query()->firstOrCreate(
                ['event_id' => $eventId],
                ['template' => $template, 'object_type' => 'order', 'object_id' => $order->order_number, 'status' => 'pending'],
            );
        } catch (UniqueConstraintViolationException) {
            return;
        }

        if ($delivery->status === 'sent') {
            return;
        }

        try {
            $messageId = $this->email->send(new EmailMessage(
                to: $order->customer_email,
                template: $template,
                data: $this->data($order, $template, $context),
                idempotencyKey: $eventId,
            ));
        } catch (ProviderException $e) {
            $delivery->update(['status' => 'failed', 'error_code' => $e->errorCode]);

            if ($e->retryable) {
                throw $e;
            }

            return;
        }

        $delivery->update(['status' => 'sent', 'message_id' => $messageId, 'error_code' => null]);
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function data(Order $order, string $template, array $context): array
    {
        $data = [
            'subject' => sprintf(self::SUBJECTS[$template] ?? 'Order %s', $order->order_number),
            'customerName' => $order->customer_name,
            'orderNumber' => $order->order_number,
            'invoiceNumber' => $order->invoice_number,
            'statusLabel' => $order->status->label(),
            'total' => 'Rp'.number_format($order->total, 0, ',', '.'),
            'expiresAt' => JakartaTime::format($order->expires_at),
            'items' => $order->items->map(fn ($item) => [
                'name' => $item->product_name,
                'variant' => $item->variant_label,
                'quantity' => $item->quantity,
            ])->all(),
            'url' => $order->customer_id !== null
                ? route($template === 'shipment.status_changed' ? 'orders.tracking.show' : 'orders.show', $order)
                : URL::signedRoute('orders.confirmation', $order, now()->addDays(30)),
        ];

        return array_replace($data, $context);
    }
}
