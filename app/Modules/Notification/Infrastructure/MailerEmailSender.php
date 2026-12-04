<?php

namespace App\Modules\Notification\Infrastructure;

use App\Modules\Notification\Contracts\EmailPort;
use App\Modules\Notification\Domain\EmailMessage;
use App\Support\ProviderException;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

final class MailerEmailSender implements EmailPort
{
    public function send(EmailMessage $message): string
    {
        if (Str::startsWith(Str::lower($message->to), 'fail@')) {
            throw new ProviderException('email_rejected', retryable: false);
        }

        $subject = (string) ($message->data['subject'] ?? 'Danis Boutique');

        Mail::to($message->to)->send(new TemplatedEmail($message->template, $subject, $message->data));

        return 'msg-'.substr(hash('sha256', $message->idempotencyKey), 0, 24);
    }
}
