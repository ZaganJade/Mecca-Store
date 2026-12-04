<?php

namespace App\Modules\Customer\Domain;

use App\Models\User;

/**
 * Pelanggan hanya boleh melihat dan mengubah alamat miliknya (anti-IDOR, AD-5).
 */
class CustomerAddressPolicy
{
    public function manage(User $user, CustomerAddress $address): bool
    {
        return $address->user_id === $user->id;
    }
}
