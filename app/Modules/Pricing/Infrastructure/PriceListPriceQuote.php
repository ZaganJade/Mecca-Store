<?php

namespace App\Modules\Pricing\Infrastructure;

use App\Modules\Catalog\Contracts\CheckoutCatalog;
use App\Modules\Customer\Contracts\AgentDirectory;
use App\Modules\Pricing\Contracts\CartPriceQuote;
use App\Modules\Pricing\Contracts\HppLookup;
use App\Modules\Pricing\Contracts\PriceQuote;
use Illuminate\Validation\ValidationException;

/**
 * Implementasi resmi Story 10.3 yang menggantikan `CurrentCartPriceQuote` (AD-14, FR-029, AC-10.4):
 *
 * - Harga retail diambil dari `sku_price_lists` yang efektif pada waktu quote,
 *   fallback ke harga retail Catalog bila SKU belum memiliki entri price list.
 * - Harga agen hanya aktif bila `AgentDirectory::activeAgent` mengembalikan agen active (BRULE-11):
 *   memakai override `sku_price_lists` per level bila ada, atau fallback retail efektif minus diskon level.
 * - Menyertakan snapshot HPP aktif dari `HppLookup` (BRULE-14/16).
 */
final class PriceListPriceQuote implements PriceQuote
{
    public function __construct(
        private readonly CheckoutCatalog $catalog,
        private readonly PriceListResolver $priceLists,
        private readonly HppLookup $hppLookup,
        private readonly AgentDirectory $agents,
    ) {}

    public function forCart(array $lines, ?int $customerId): CartPriceQuote
    {
        $skuIds = array_values(array_unique(array_column($lines, 'sku_id')));

        if ($skuIds === []) {
            return new CartPriceQuote([], 0, 0, false);
        }

        $now = now();
        $skus = $this->catalog->findMany($skuIds);
        $hppMap = $this->hppLookup->effectiveAt($skuIds, $now);
        $activeAgent = $this->agents->activeAgent($customerId);
        $retailOverrides = $this->priceLists->effectiveRetailAt($skuIds, $now);
        $agentOverrides = $activeAgent !== null
            ? $this->priceLists->effectiveAgentAt($skuIds, $activeAgent->level, $now)
            : [];

        $pricedLines = [];
        $subtotal = 0;
        $weightGram = 0;
        $agentAppliedAny = false;
        $errors = [];

        foreach ($lines as $line) {
            $skuId = $line['sku_id'];
            $quantity = $line['quantity'];
            $sku = $skus[$skuId] ?? null;

            if ($sku === null || $sku->weightGram < 1) {
                $errors['items.'.$skuId] = 'SKU tidak aktif/tidak tersedia atau berat pengiriman belum valid.';

                continue;
            }

            if ($quantity < 1) {
                $errors['items.'.$skuId] = 'Jumlah item harus lebih dari nol.';

                continue;
            }

            $retailPrice = isset($retailOverrides[$skuId])
                ? $retailOverrides[$skuId]->price
                : $sku->retailPrice;
            $unitPrice = $retailPrice;

            if ($activeAgent !== null) {
                $unitPrice = isset($agentOverrides[$skuId])
                    ? $agentOverrides[$skuId]->price
                    : $retailPrice - intdiv($retailPrice * $activeAgent->discountBps + 5_000, 10_000);
                $agentAppliedAny = true;
            }

            $lineSubtotal = $unitPrice * $quantity;
            $subtotal += $lineSubtotal;
            $weightGram += $sku->weightGram * $quantity;

            $pricedLines[] = [
                'sku_id' => $skuId,
                'product_id' => $sku->productId,
                'sku' => $sku->sku,
                'product_name' => $sku->name,
                'variant_label' => $sku->variantLabel,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'unit_hpp' => ($hppMap[$skuId]['is_complete'] ?? false) ? $hppMap[$skuId]['hpp'] : null,
                'line_total' => $lineSubtotal,
                'weight_gram' => $sku->weightGram,
                'cod_eligible' => $sku->codEligible,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return new CartPriceQuote($pricedLines, $subtotal, $weightGram, $agentAppliedAny);
    }
}
