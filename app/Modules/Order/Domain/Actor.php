<?php

namespace App\Modules\Order\Domain;

final readonly class Actor
{
    public function __construct(
        public ActorType $type,
        public ?int $id = null,
    ) {}

    public static function system(): self
    {
        return new self(ActorType::System);
    }

    public static function customer(int $userId): self
    {
        return new self(ActorType::Customer, $userId);
    }

    public static function admin(int $userId): self
    {
        return new self(ActorType::Admin, $userId);
    }

    public static function owner(int $userId): self
    {
        return new self(ActorType::Owner, $userId);
    }
}
