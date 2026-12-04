<?php

namespace App\Modules\Customer\Actions;

use App\Modules\Customer\Domain\CustomerAddress;
use Illuminate\Support\Facades\DB;

final class DeleteCustomerAddress
{
    public function handle(CustomerAddress $address): void
    {
        DB::transaction(function () use ($address): void {
            $wasDefault = $address->is_default;
            $userId = $address->user_id;
            $address->delete();

            if ($wasDefault) {
                CustomerAddress::query()
                    ->where('user_id', $userId)
                    ->oldest('id')
                    ->limit(1)
                    ->update(['is_default' => true]);
            }
        });
    }
}
