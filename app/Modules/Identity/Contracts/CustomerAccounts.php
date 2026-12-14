<?php

namespace App\Modules\Identity\Contracts;

use App\Models\User;
use App\Modules\Identity\Domain\Enums\UserStatus;
use DomainException;

/**
 * Status akun pelanggan/agen yang boleh diubah admin (UC-017 langkah 2, FR-032).
 */
interface CustomerAccounts
{
    /**
     * @throws DomainException bila akun bukan pelanggan/agen, sudah dianonimkan, atau reason kosong saat menonaktifkan
     */
    public function changeStatus(User $actor, User $customer, UserStatus $status, ?string $reason = null, ?string $ipAddress = null): void;
}
