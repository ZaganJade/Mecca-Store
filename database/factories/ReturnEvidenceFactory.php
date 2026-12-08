<?php

namespace Database\Factories;

use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnEvidence;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<ReturnEvidence> */
class ReturnEvidenceFactory extends Factory
{
    protected $model = ReturnEvidence::class;

    public function definition(): array
    {
        return [
            'return_id' => ReturnCase::factory(), 'path' => 'returns/evidence/'.Str::uuid().'.png',
            'mime_type' => 'image/png', 'bytes' => 0,
            'uploaded_by' => fn (array $attributes): int => ReturnCase::query()->whereKey($attributes['return_id'])->firstOrFail()->customer_id,
            'created_at' => now(),
        ];
    }
}
