<?php

namespace App\Modules\Promotion\Contracts;

final readonly class SocialPublicationRequest
{
    /** @param list<string> $mediaPaths */
    public function __construct(
        public string $channel,
        public string $caption,
        public array $mediaPaths,
        public string $campaignUrl,
        public string $idempotencyKey,
    ) {}
}
