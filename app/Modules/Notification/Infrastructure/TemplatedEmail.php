<?php

namespace App\Modules\Notification\Infrastructure;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use InvalidArgumentException;

final class TemplatedEmail extends Mailable
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly string $template,
        public readonly string $subjectLine,
        public readonly array $payload,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        $view = match ($this->template) {
            'auth.password_reset' => 'mail.auth.password-reset',
            'order.placed' => 'mail.order.placed',
            'order.paid' => 'mail.order.paid',
            'order.cancelled' => 'mail.order.cancelled',
            'shipment.status_changed' => 'mail.shipping.status-changed',
            'inventory.low_stock' => 'mail.inventory.low-stock',
            default => throw new InvalidArgumentException("Template email tidak dikenal: {$this->template}"),
        };

        return new Content(markdown: $view, with: $this->payload);
    }
}
