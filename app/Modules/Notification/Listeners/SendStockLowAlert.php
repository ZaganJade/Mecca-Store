<?php

namespace App\Modules\Notification\Listeners;

use App\Modules\Identity\Contracts\StaffDirectory;
use App\Modules\Inventory\Domain\Events\StockLow;
use App\Modules\Notification\Contracts\EmailPort;
use App\Modules\Notification\Domain\EmailMessage;
use App\Modules\Notification\Domain\NotificationDelivery;
use App\Support\ProviderException;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Email digest stok menipis ke staf (FR-025, `StockLow` → Notification).
 *
 * Idempotent per (event, penerima): retry hanya mengirim ke penerima yang belum
 * berstatus sent. Kunci delivery = 26 karakter pertama sha256 agar muat di
 * kolom `event_id`.
 */
final class SendStockLowAlert implements ShouldQueue
{
    public int $tries = 3;

    public int $backoff = 75;

    public function __construct(
        private readonly StaffDirectory $staff,
        private readonly EmailPort $email,
    ) {}

    public function handle(StockLow $event): void
    {
        $retryable = null;

        foreach ($this->staff->emails() as $userId => $address) {
            $key = substr(hash('sha256', "{$event->eventId}:{$userId}"), 0, 26);
            $delivery = NotificationDelivery::query()->firstOrCreate(
                ['event_id' => $key],
                ['template' => 'inventory.low_stock', 'object_type' => 'user', 'object_id' => (string) $userId, 'status' => 'pending'],
            );

            if ($delivery->status === 'sent') {
                continue;
            }

            try {
                $messageId = $this->email->send(new EmailMessage(
                    to: $address,
                    template: 'inventory.low_stock',
                    data: [
                        'subject' => sprintf('%d SKU stok menipis', count($event->items)),
                        'items' => $event->items,
                        'url' => route('admin.stock.low'),
                    ],
                    idempotencyKey: $key,
                ));
            } catch (ProviderException $e) {
                $delivery->update(['status' => 'failed', 'error_code' => $e->errorCode]);
                $retryable = $e->retryable ? $e : $retryable;

                continue;
            }

            $delivery->update(['status' => 'sent', 'message_id' => $messageId, 'error_code' => null]);
        }

        // Lempar ulang setelah semua penerima dicoba agar queue me-retry yang gagal saja.
        if ($retryable !== null) {
            throw $retryable;
        }
    }
}
