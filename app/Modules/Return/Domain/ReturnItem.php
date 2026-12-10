<?php

namespace App\Modules\Return\Domain;

use Database\Factories\ReturnItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $return_id
 * @property int $order_item_id
 * @property int|null $product_variant_id
 * @property string $sku
 * @property string $product_name
 * @property int $quantity
 * @property int $eligible_item_amount
 */
#[Fillable(['order_item_id', 'product_variant_id', 'sku', 'product_name', 'quantity', 'eligible_item_amount'])]
class ReturnItem extends Model
{
    /** @use HasFactory<ReturnItemFactory> */
    use HasFactory;

    public $timestamps = false;

    /** @return HasOne<ReturnInspection, $this> */
    public function inspection(): HasOne
    {
        return $this->hasOne(ReturnInspection::class, 'return_item_id');
    }

    protected static function newFactory(): ReturnItemFactory
    {
        return ReturnItemFactory::new();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['quantity' => 'integer', 'eligible_item_amount' => 'integer'];
    }
}
