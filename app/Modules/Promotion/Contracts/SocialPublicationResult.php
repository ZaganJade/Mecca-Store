<?php

namespace App\Modules\Promotion\Contracts;

final readonly class SocialPublicationResult
{
    public function __construct(public ?string $postRef, public string $mode) {}
}
