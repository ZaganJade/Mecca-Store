<?php

namespace App\Modules\Checkout\Http\Resources;

use App\Modules\Checkout\Domain\CartAdjustment;
use App\Modules\Checkout\Domain\CartLine;
use App\Modules\Checkout\Domain\CartSummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Props halaman cart (AD-6). Semua nominal berasal dari server dan berupa
 * integer rupiah; React hanya memformat (AD-10).
 *
 * `promotion` adalah indikasi voucher relevan dari modul Promotion
 * (AC-3.8); null bila tidak ada voucher yang cocok dengan isi cart.
 *
 * @mixin CartSummary
 */
class CartSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'lines' => array_map(
                fn (CartLine $line): array => [
                    'id' => $line->id,
                    'variant_id' => $line->variantId,
                    'sku' => $line->sku,
                    'name' => $line->name,
                    'variant_label' => $line->variantLabel,
                    'unit_price' => $line->unitPrice,
                    'current_unit_price' => $line->currentUnitPrice,
                    'qty' => $line->qty,
                    'subtotal' => $line->subtotal,
                    'available' => $line->available,
                    'in_stock' => $line->inStock,
                    'stock_available' => $line->stockAvailable,
                    'over_stock' => $line->overStock,
                    'price_changed' => $line->priceChanged,
                    'stock_status' => $line->stockStatus,
                    'retail_unit_price' => $line->retailUnitPrice,
                    'agent_price' => $line->agentPrice,
                ],
                $this->lines,
            ),
            'item_count' => $this->itemCount,
            'subtotal' => $this->subtotal,
            'has_unavailable_items' => $this->hasUnavailableItems,
            'has_stock_issues' => $this->hasStockIssues,
            'has_price_changes' => $this->hasPriceChanges,
            'promotion' => $this->promotion,
            'agent' => $this->agent,
            'adjustments' => array_map(
                fn (CartAdjustment $adjustment): array => [
                    'line_id' => $adjustment->lineId,
                    'name' => $adjustment->name,
                    'previous_qty' => $adjustment->previousQty,
                    'new_qty' => $adjustment->newQty,
                ],
                $this->adjustments,
            ),
        ];
    }
}
