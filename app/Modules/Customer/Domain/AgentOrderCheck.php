<?php

namespace App\Modules\Customer\Domain;

final readonly class AgentOrderCheck
{
    /**
     * @param  list<string>  $violations
     */
    public function __construct(
        public bool $applies,
        public ?string $level,
        public ?int $minOrderQty,
        public int $totalQty,
        public bool $retailVouchersAllowed,
        public array $violations,
        public ?string $levelLabel = null,
    ) {}

    public function passes(): bool
    {
        return $this->violations === [];
    }
}
