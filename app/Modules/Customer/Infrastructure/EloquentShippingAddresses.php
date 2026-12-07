<?php

namespace App\Modules\Customer\Infrastructure;

use App\Modules\Customer\Contracts\ShippingAddresses;
use App\Modules\Customer\Domain\CustomerAddress;

final class EloquentShippingAddresses implements ShippingAddresses
{
    public function forCustomer(int $userId): array
    {
        return array_values(CustomerAddress::query()->where('user_id', $userId)->orderByDesc('is_default')->orderBy('id')
            ->get()->map(fn (CustomerAddress $address): array => $this->snapshot($address))->all());
    }

    public function findOwned(int $userId, int $addressId): ?array
    {
        $address = CustomerAddress::query()->where('user_id', $userId)->find($addressId);

        return $address === null ? null : $this->snapshot($address);
    }

    /** @return array<string, int|string|bool|null> */
    private function snapshot(CustomerAddress $address): array
    {
        return $address->only(['id', 'label', 'recipient_name', 'phone', 'address_line', 'district', 'city', 'province', 'postal_code', 'is_default']);
    }
}
