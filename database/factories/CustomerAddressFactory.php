<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Customer\Domain\CustomerAddress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerAddress>
 */
class CustomerAddressFactory extends Factory
{
    protected $model = CustomerAddress::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'label' => 'Rumah',
            'recipient_name' => fake()->name(),
            'phone' => '0812'.fake()->numerify('########'),
            'address_line' => fake()->streetAddress(),
            'district' => 'Wonokromo',
            'city' => 'Surabaya',
            'province' => 'Jawa Timur',
            'postal_code' => '60243',
            'is_default' => false,
        ];
    }
}
