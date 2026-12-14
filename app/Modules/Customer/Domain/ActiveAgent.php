<?php

namespace App\Modules\Customer\Domain;

final readonly class ActiveAgent
{
    public function __construct(
        public int $userId,
        public string $level,
        public int $minOrderQty,
        public int $discountBps,
        public string $stockVisibility,
        public string $levelLabel,
    ) {}
}
