<?php

namespace App\Modules\Pricing\Infrastructure;

use App\Models\User;
use App\Modules\Catalog\Contracts\CheckoutCatalog;
use App\Modules\Pricing\Contracts\AgentPriceQuote;
use App\Modules\Pricing\Contracts\CartPriceQuote;
use App\Modules\Pricing\Contracts\HppLookup;
use App\Modules\Pricing\Contracts\PriceQuote;
use Illuminate\Validation\ValidationException;

final class CurrentCartPriceQuote implements PriceQuote
{
    public function __construct(
        private readonly CheckoutCatalog $catalog,
        private readonly AgentPriceQuote $agentPrices,
        private readonly HppLookup $hpp,
    ) {}

    public function forCart(array $lines, ?int $customerId): CartPriceQuote
    {
        $ids = array_column($lines, 'sku_id');
        $skus = $this->catalog->findMany($ids);
        $viewer = $customerId === null ? null : User::query()->find($customerId);
        $agentPrices = $this->agentPrices->forViewer($ids, $viewer);
        $hpp = $this->hpp->effectiveAt($ids, now());
        $result = [];
        $subtotal = 0;
        $weight = 0;
        $hasAgentPrices = false;
        $errors = [];
        foreach ($lines as $line) {
            $id = $line['sku_id'];
            $sku = $skus[$id] ?? null;
            if ($sku === null || $sku->weightGram < 1) {
                $errors['items.'.$id] = 'SKU tidak aktif/tidak tersedia atau berat pengiriman belum valid.';

                continue;
            }
            if ($line['quantity'] < 1) {
                $errors['items.'.$id] = 'Jumlah item harus lebih dari nol.';

                continue;
            }
            $price = $agentPrices[$id] ?? $sku->retailPrice;
            $hasAgentPrices = $hasAgentPrices || ($agentPrices[$id] ?? null) !== null;
            $total = $price * $line['quantity'];
            $subtotal += $total;
            $weight += $sku->weightGram * $line['quantity'];
            $result[] = [
                'sku_id' => $id, 'product_id' => $sku->productId, 'sku' => $sku->sku, 'product_name' => $sku->name,
                'variant_label' => $sku->variantLabel, 'quantity' => $line['quantity'], 'unit_price' => $price,
                'unit_hpp' => ($hpp[$id]['is_complete'] ?? false) ? $hpp[$id]['hpp'] : null,
                'line_total' => $total, 'weight_gram' => $sku->weightGram, 'cod_eligible' => $sku->codEligible,
            ];
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return new CartPriceQuote($result, $subtotal, $weight, $hasAgentPrices);
    }
}
