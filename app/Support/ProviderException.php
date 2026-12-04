<?php

namespace App\Support;

use RuntimeException;

/**
 * Kegagalan panggilan provider lewat port (AD-11).
 */
final class ProviderException extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        public readonly bool $retryable,
        string $message = '',
    ) {
        parent::__construct($message !== '' ? $message : $errorCode);
    }
}
