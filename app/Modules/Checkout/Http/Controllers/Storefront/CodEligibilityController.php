<?php

namespace App\Modules\Checkout\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Checkout\Contracts\CodEligibilityCheck;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Ringkasan kelayakan COD untuk checkout (AC-5.5). Halaman checkout penuh
 * (5.1) memakai kontrak yang sama; di sini hanya props kelayakan.
 */
class CodEligibilityController extends Controller
{
    public function show(Request $request, CodEligibilityCheck $cod): Response
    {
        $validated = $request->validate([
            'area_code' => ['nullable', 'string', 'max:32'],
            'total' => ['nullable', 'integer', 'min:0'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer'],
        ]);

        $result = $cod->evaluate([
            'area_code' => (string) ($validated['area_code'] ?? ''),
            'total' => (int) ($validated['total'] ?? 0),
            'product_ids' => array_map('intval', $validated['product_ids'] ?? []),
            'customer_id' => $request->user()?->id,
        ]);

        return Inertia::render('storefront/checkout/cod', [
            'eligibility' => $result->toArray(),
        ]);
    }
}
