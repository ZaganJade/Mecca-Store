<?php

namespace App\Support\Queue;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Shared worker policy for retryable jobs adopting the platform defaults (ARC-03). */
abstract class BackgroundJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    /** Laravel keeps this payload UUID unchanged across automatic retries. */
    public function correlationId(): ?string
    {
        return $this->job?->uuid();
    }
}
