<?php

namespace App\Modules\Pricing\Domain;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * @property int $id
 * @property int $hpp_version_id
 * @property HppComponentType $component
 * @property string $label
 * @property int $amount
 */
#[Fillable(['hpp_version_id', 'component', 'label', 'amount'])]
class HppComponent extends Model
{
    public $timestamps = false;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Komponen HPP tidak boleh diubah; buat versi baru.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'component' => HppComponentType::class,
            'amount' => 'integer',
        ];
    }
}
