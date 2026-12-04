<?php

namespace App\Modules\Checkout\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Checkout\Actions\AddItemToCart;
use App\Modules\Checkout\Actions\BuildCartSummary;
use App\Modules\Checkout\Actions\RemoveCartItem;
use App\Modules\Checkout\Actions\ResolveCurrentCart;
use App\Modules\Checkout\Actions\UpdateCartItemQuantity;
use App\Modules\Checkout\Domain\CartItem;
use App\Modules\Checkout\Domain\Exceptions\SkuNotPurchasable;
use App\Modules\Checkout\Http\Requests\StoreCartItemRequest;
use App\Modules\Checkout\Http\Requests\UpdateCartItemRequest;
use App\Modules\Checkout\Http\Resources\CartSummaryResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Cart tamu dan akun (UC-004, FR-009, DAT-17).
 *
 * Guest memakai token cart di session; setelah login cart digabung ke akun
 * oleh listener Login (AC-3.6). Semua perubahan baris dibatasi ke cart milik
 * sesi/akun saat ini.
 */
class CartController extends Controller
{
    public function __construct(private readonly ResolveCurrentCart $resolveCart) {}

    public function index(Request $request, BuildCartSummary $buildSummary): Response
    {
        $summary = $buildSummary->handle($this->resolveCart->handle($request));

        return Inertia::render('storefront/cart/index', [
            'cart' => (new CartSummaryResource($summary))->resolve($request),
            'max_qty' => CartItem::MAX_QTY,
        ]);
    }

    public function store(StoreCartItemRequest $request, AddItemToCart $addItem): RedirectResponse
    {
        try {
            $addItem->handle(
                cart: $this->resolveCart->handle($request),
                variantId: (int) $request->validated('product_variant_id'),
                qty: (int) $request->validated('quantity'),
            );
        } catch (SkuNotPurchasable $exception) {
            throw ValidationException::withMessages([
                'product_variant_id' => $exception->getMessage(),
            ]);
        }

        return redirect()->route('cart.index');
    }

    public function update(
        UpdateCartItemRequest $request,
        CartItem $cartItem,
        UpdateCartItemQuantity $updateQuantity,
    ): RedirectResponse {
        $this->ensureOwnedByCurrentCart($request, $cartItem);
        $updateQuantity->handle($cartItem, (int) $request->validated('quantity'));

        return redirect()->route('cart.index');
    }

    public function destroy(
        Request $request,
        CartItem $cartItem,
        RemoveCartItem $removeItem,
    ): RedirectResponse {
        $this->ensureOwnedByCurrentCart($request, $cartItem);
        $removeItem->handle($cartItem);

        return redirect()->route('cart.index');
    }

    /**
     * Baris cart pengguna lain tidak boleh tampil sebagai 403 karena itu
     * membocorkan keberadaan baris; perlakukan seperti tidak ditemukan.
     */
    private function ensureOwnedByCurrentCart(Request $request, CartItem $cartItem): void
    {
        $cart = $this->resolveCart->handle($request);

        abort_unless($cartItem->cart_id === $cart->id, 404);
    }
}
