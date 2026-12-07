<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Promotion\Domain\Voucher;
use App\Modules\Promotion\Domain\VoucherType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Voucher> */
class VoucherFactory extends Factory
{
    protected $model = Voucher::class;

    public function definition(): array
    {
        return [
            'code' => 'VOUCHER'.Str::upper(Str::random(6)),
            'name' => 'Fixture voucher',
            'type' => VoucherType::Item,
            'value' => 30_000,
            'min_spend' => 0,
            'total_quota' => 100,
            'per_user_quota' => 1,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'is_active' => true,
            'created_by' => User::factory()->owner(),
        ];
    }

    public function freeShipping(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => VoucherType::FreeShipping,
            'value' => 20_000,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
