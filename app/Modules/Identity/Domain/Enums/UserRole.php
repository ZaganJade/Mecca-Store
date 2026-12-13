<?php

namespace App\Modules\Identity\Domain\Enums;

enum UserRole: string
{
    case Customer = 'customer';
    case Agent = 'agent';
    case Admin = 'admin';
    case Owner = 'owner';

    public function defaultRedirectRoute(): string
    {
        return match ($this) {
            self::Admin, self::Owner => '/admin',
            self::Customer, self::Agent => '/account',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Pelanggan',
            self::Agent => 'Agen',
            self::Admin => 'Admin',
            self::Owner => 'Owner',
        };
    }

    /**
     * Admin dan owner mengakses dashboard operasional.
     */
    public function isStaff(): bool
    {
        return $this === self::Admin || $this === self::Owner;
    }

    /**
     * Pelanggan dan agen berbelanja di storefront dan punya alamat pengiriman.
     */
    public function isShopper(): bool
    {
        return $this === self::Customer || $this === self::Agent;
    }
}
