<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Modules\Identity\Actions\RegisterCustomerAction;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    public function __construct(
        private readonly RegisterCustomerAction $registerCustomer,
    ) {}

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        return $this->registerCustomer->execute($input, request()->ip());
    }
}
