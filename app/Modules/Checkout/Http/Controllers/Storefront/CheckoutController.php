<?php

namespace App\Modules\Checkout\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Checkout\Actions\BuildCheckoutPreview;
use App\Modules\Checkout\Actions\ResolveCurrentCart;
use App\Modules\Checkout\Http\Resources\CheckoutPreviewResource;
use App\Modules\Customer\Contracts\ShippingAddresses;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly ResolveCurrentCart $carts,
        private readonly BuildCheckoutPreview $preview,
        private readonly ShippingAddresses $addresses,
    ) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $cart = $this->carts->handle($request);
        if (! $cart->items()->exists()) {
            return to_route('cart.index')->withErrors(['cart' => 'Keranjang kosong. Tambahkan item sebelum checkout.']);
        }
        $draft = $request->session()->get('checkout.draft');
        $selection = $request->session()->get('checkout.selection');
        try {
            $preview = $this->preview->handle($cart, $request->user(), $draft['address'] ?? null, $selection);
        } catch (ValidationException $exception) {
            $request->session()->forget(['checkout.selection', 'checkout.review']);

            return to_route('cart.index')->withErrors($exception->errors());
        }

        return Inertia::render('storefront/checkout/index', [
            'step' => $selection !== null ? 'review' : ($draft !== null ? 'shipping' : 'address'),
            'addresses' => $request->user() === null ? [] : $this->addresses->forCustomer($request->user()->id),
            'draft' => $draft, 'selection' => $selection,
            'preview' => (new CheckoutPreviewResource($preview))->resolve($request),
            'identity' => ['name' => $request->user()?->name, 'email' => $request->user()?->email],
            'can_place_order' => false,
        ]);
    }

    public function address(Request $request): RedirectResponse
    {
        $viewer = $request->user();
        $this->preview->handle($this->carts->handle($request), $request->user());
        $data = $request->validate([
            'customer_email' => [$request->user() === null ? 'required' : 'nullable', 'email', 'max:255'],
            'address_id' => ['nullable', 'integer', 'min:1'],
            'recipient_name' => ['required_without:address_id', 'nullable', 'string', 'max:120'],
            'phone' => ['required_without:address_id', 'nullable', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'address_line' => ['required_without:address_id', 'nullable', 'string', 'max:500'],
            'city' => ['required_without:address_id', 'nullable', 'string', 'max:120'],
            'province' => ['required_without:address_id', 'nullable', 'string', 'max:120'],
            'postal_code' => ['required_without:address_id', 'nullable', 'digits:5'],
            'area_code' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{1,100}\z/'],
        ]);
        $address = $data;
        if (! empty($data['address_id'])) {
            $address = $request->user() === null ? null : $this->addresses->findOwned($request->user()->id, $data['address_id']);
            if ($address === null) {
                throw ValidationException::withMessages(['address_id' => 'Alamat tidak ditemukan pada akun Anda.']);
            }
        }
        $address = array_intersect_key($address, array_flip(['recipient_name', 'phone', 'address_line', 'city', 'province', 'postal_code']));
        $address['area_code'] = $data['area_code'];
        $draft = [
            'customer_name' => $viewer !== null ? $viewer->name : $address['recipient_name'],
            'customer_email' => $viewer !== null ? $viewer->email : $data['customer_email'],
            'address' => $address,
        ];
        // Quote dilakukan sebelum menyimpan draft agar kegagalan tidak menghasilkan state setengah jadi.
        $this->preview->handle($this->carts->handle($request), $request->user(), $address);
        $request->session()->put('checkout.draft', $draft);
        $request->session()->forget(['checkout.selection', 'checkout.review']);

        return to_route('checkout.show');
    }

    public function shipping(Request $request): RedirectResponse
    {
        $selection = $request->validate([
            'courier' => ['required', 'string', 'max:100'],
            'service' => ['required', 'string', 'max:100'],
            'payment_method' => ['required', 'in:online,cod'],
        ]);
        $draft = $request->session()->get('checkout.draft');
        if (! is_array($draft)) {
            throw ValidationException::withMessages(['address' => 'Isi alamat terlebih dahulu.']);
        }
        $preview = $this->preview->handle($this->carts->handle($request), $request->user(), $draft['address'], $selection);
        $request->session()->put('checkout.selection', $selection);
        $request->session()->put('checkout.review', $preview);

        return to_route('checkout.show');
    }

    public function restart(Request $request): RedirectResponse
    {
        $request->session()->forget(['checkout.draft', 'checkout.selection', 'checkout.review']);

        return to_route('checkout.show');
    }
}
