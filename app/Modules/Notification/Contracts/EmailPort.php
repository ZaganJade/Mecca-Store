<?php

namespace App\Modules\Notification\Contracts;

use App\Modules\Notification\Domain\EmailMessage;
use App\Support\ProviderException;

/**
 * Port pengiriman email (AD-11). Driver default `log`: email dirender lalu
 * dikirim lewat mailer Laravel (MAIL_MAILER=log di dev, array di test).
 */
interface EmailPort
{
    /**
     * @return string message_id
     *
     * @throws ProviderException alamat `fail@...` selalu ditolak (skenario mock)
     */
    public function send(EmailMessage $message): string;
}
