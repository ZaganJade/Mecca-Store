<?php

namespace App\Modules\Customer\Actions;

use App\Models\User;
use App\Modules\Customer\Domain\CustomerAddress;
use Illuminate\Support\Facades\DB;

final class SaveCustomerAddress
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $user, array $data, ?CustomerAddress $address = null): CustomerAddress
    {
        return DB::transaction(function () use ($user, $data, $address): CustomerAddress {
            $address ??= new CustomerAddress;
            $isFirst = ! $user->addresses()->whereKeyNot($address->id ?? 0)->exists();
            $makeDefault = $isFirst || (bool) ($data['is_default'] ?? false);

            if ($makeDefault) {
                $user->addresses()->whereKeyNot($address->id ?? 0)->update(['is_default' => false]);
            }

            $address->fill([...$data, 'is_default' => $makeDefault || ($address->exists && $address->is_default)]);
            $address->user()->associate($user);
            $address->save();

            return $address->refresh();
        });
    }
}
