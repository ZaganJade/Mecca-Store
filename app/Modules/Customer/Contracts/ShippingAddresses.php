<?php

namespace App\Modules\Customer\Contracts;

interface ShippingAddresses
{
    /** @return list<array<string, int|string|bool|null>> */
    public function forCustomer(int $userId): array;

    /** @return array<string, int|string|bool|null>|null */
    public function findOwned(int $userId, int $addressId): ?array;
}
