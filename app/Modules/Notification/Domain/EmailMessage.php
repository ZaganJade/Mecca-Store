<?php

namespace App\Modules\Notification\Domain;

final readonly class EmailMessage
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public string $to,
        public string $template,
        public array $data,
        public string $idempotencyKey,
    ) {}
}
