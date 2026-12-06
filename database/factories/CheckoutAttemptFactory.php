<?php

namespace Database\Factories;

use App\Modules\Checkout\Domain\Cart;
use App\Modules\Checkout\Domain\CheckoutAttempt;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<CheckoutAttempt> */
class CheckoutAttemptFactory extends Factory
{
    protected $model = CheckoutAttempt::class;

    public function definition(): array
    {
        return ['cart_id' => Cart::factory(), 'token' => (string) Str::uuid(), 'review_hash' => hash('sha256', 'fixture')];
    }
}
