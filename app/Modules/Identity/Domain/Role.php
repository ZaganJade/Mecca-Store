<?php

namespace App\Modules\Identity\Domain;

/**
 * Peran dasar pengguna (FR-003). Permission granular per aksi menyusul di Story 15.2.
 */
enum Role: string
{
    case Customer = 'customer';
    case Agent = 'agent';
    case Admin = 'admin';
    case Owner = 'owner';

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
