<?php

namespace App\Modules\Checkout\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Checkout\Actions\BuildCheckoutPreview;
use App\Modules\Checkout\Actions\PlaceCheckout;
use App\Modules\Checkout\Actions\ResolveCurrentCart;
use App\Modules\Checkout\Domain\CheckoutAttempt;
use App\Modules\Checkout\Domain\CheckoutReview;
use App\Modules\Checkout\Http\Resources\CheckoutPreviewResource;
use App\Modules\Customer\Contracts\ShippingAddresses;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly ResolveCurrentCart $carts,
        private readonly BuildCheckoutPreview $preview,
        private readonly ShippingAddresses $addresses,
        private readonly Settings $settings,
    ) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $cart = $this->carts->handle($request);
        if (! $cart->items()->exists()) {
            return to_route('cart.index')->withErrors(['cart' => 'Keranjang kosong. Tambahkan item sebelum checkout.']);
        }
        $draft = $request->session()->get('checkout.draft');
        $selection = $request->session()->get('checkout.selection');
        if ($draft !== null && ($draft['cart_id'] ?? null) !== $cart->id) {
            $request->session()->forget(['checkout.draft', 'checkout.selection', 'checkout.review', 'checkout.token']);
            $draft = null;
            $selection = null;
        }
        try {
            $preview = $this->preview->handle(
                $cart,
                $request->user(),
                $draft['address'] ?? null,
                $selection,
                customerEmail: $draft['customer_email'] ?? null,
            );
        } catch (ValidationException $exception) {
            $request->session()->forget(['checkout.selection', 'checkout.review', 'checkout.token']);

            return to_route('cart.index')->withErrors($exception->errors());
        }

        return Inertia::render('storefront/checkout/index', [
            'step' => $selection !== null ? 'review' : ($draft !== null ? 'shipping' : 'address'),
            'addresses' => $request->user() === null ? [] : $this->addresses->forCustomer($request->user()->id),
            'draft' => $draft, 'selection' => $selection,
            'preview' => (new CheckoutPreviewResource($preview))->resolve($request),
            'identity' => ['name' => $request->user()?->name, 'email' => $request->user()?->email],
            'max_vouchers' => $this->maxVouchers(),
            'can_place_order' => true,
            'checkout_token' => $request->session()->get('checkout.token'),
        ]);
    }

    public function address(Request $request): RedirectResponse
    {
        $viewer = $request->user();
        $this->preview->handle($this->carts->handle($request), $request->user());
        // Validasi hanya field mode alamat yang aktif; nilai basi dari form alamat
        // baru yang tersembunyi tidak boleh menolak alamat tersimpan (AC-5.2).
        $addressRules = $request->filled('address_id') ? [] : [
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'address_line' => ['required', 'string', 'max:500'],
            'district' => ['nullable', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:120'],
            'province' => ['required', 'string', 'max:120'],
            'postal_code' => ['required', 'digits:5'],
        ];
        $data = $request->validate([
            'customer_email' => [$request->user() === null ? 'required' : 'nullable', 'email', 'max:255'],
            'address_id' => ['nullable', 'integer', 'min:1'],
            ...$addressRules,
        ]);
        $address = $data;
        if (! empty($data['address_id'])) {
            $address = $request->user() === null ? null : $this->addresses->findOwned($request->user()->id, $data['address_id']);
            if ($address === null) {
                throw ValidationException::withMessages(['address_id' => 'Alamat tidak ditemukan pada akun Anda.']);
            }
        }
        $address = array_intersect_key($address, array_flip(['recipient_name', 'phone', 'address_line', 'district', 'city', 'province', 'postal_code']));
        $areas = $this->settings->get('shipping.postal_code_areas', []);
        $area = is_array($areas) ? ($areas[$address['postal_code']] ?? null) : null;
        $address['area_code'] = is_string($area) && trim($area) !== '' ? $area : null;
        $draft = [
            'cart_id' => $this->carts->handle($request)->id,
            'customer_name' => $viewer !== null ? $viewer->name : $address['recipient_name'],
            'customer_email' => $viewer !== null ? $viewer->email : $data['customer_email'],
            'address' => $address,
        ];
        // Quote dilakukan sebelum menyimpan draft agar kegagalan tidak menghasilkan state setengah jadi.
        $this->preview->handle($this->carts->handle($request), $request->user(), $address);
        $request->session()->put('checkout.draft', $draft);
        $request->session()->forget(['checkout.selection', 'checkout.review', 'checkout.token']);

        return to_route('checkout.show');
    }

    public function shipping(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'courier' => ['required', 'string', 'max:100'],
            'service' => ['required', 'string', 'max:100'],
            'payment_method' => ['required', 'in:online,cod'],
            'voucher_code' => ['nullable', 'string', 'max:40'],
            'voucher_codes' => ['nullable', 'array', 'max:5'],
            'voucher_codes.*' => ['string', 'max:40'],
        ]);
        $selection = [
            'courier' => $data['courier'],
            'service' => $data['service'],
            'payment_method' => $data['payment_method'],
            'voucher_codes' => $this->normalizeVoucherCodes($data),
        ];
        $draft = $request->session()->get('checkout.draft');
        $cart = $this->carts->handle($request);
        if (! is_array($draft) || ($draft['cart_id'] ?? null) !== $cart->id) {
            throw ValidationException::withMessages(['address' => 'Isi alamat terlebih dahulu.']);
        }
        $preview = $this->preview->handle($cart, $request->user(), $draft['address'], $selection, customerEmail: $draft['customer_email'] ?? null);
        $attempt = CheckoutAttempt::query()->create([
            'token' => (string) Str::uuid(), 'cart_id' => $cart->id,
            'review_hash' => CheckoutReview::fingerprint($cart->id, $draft, $selection, $preview),
        ]);
        $request->session()->put('checkout.selection', $selection);
        $request->session()->put('checkout.review', $preview);
        $request->session()->put('checkout.token', $attempt->token);

        return to_route('checkout.show');
    }

    public function restart(Request $request): RedirectResponse
    {
        $request->session()->forget(['checkout.draft', 'checkout.selection', 'checkout.review', 'checkout.token']);

        return to_route('checkout.show');
    }

    public function store(Request $request, PlaceCheckout $place): RedirectResponse
    {
        $data = $request->validate(['confirmed' => ['accepted'], 'idempotency_key' => ['required', 'uuid']]);
        try {
            $result = $place->handle(
                $this->carts->handle($request), $request->user(), $data['idempotency_key'],
                $request->session()->get('checkout.draft'), $request->session()->get('checkout.selection'),
            );
        } catch (ValidationException $exception) {
            $request->session()->forget(['checkout.selection', 'checkout.review', 'checkout.token']);

            return to_route('checkout.show')->withErrors($exception->errors());
        }
        $request->session()->forget(['checkout.draft', 'checkout.selection', 'checkout.review', 'checkout.token']);

        return redirect()->to($result->confirmationUrl)->with('success', 'Pesanan berhasil dibuat.');
    }

    /**
     * Kode voucher dinormalisasi sebelum hash review dibentuk agar urutan
     * dan huruf besar/kecil tidak membuat hash berubah tanpa alasan.
     *
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function normalizeVoucherCodes(array $data): array
    {
        $raw = array_merge(
            isset($data['voucher_code']) ? [(string) $data['voucher_code']] : [],
            is_array($data['voucher_codes'] ?? null) ? $data['voucher_codes'] : [],
        );
        $codes = [];

        foreach ($raw as $candidate) {
            $value = strtoupper(trim((string) $candidate));

            if ($value !== '' && ! in_array($value, $codes, true)) {
                $codes[] = $value;
            }
        }

        return $codes;
    }

    /**
     * @return array{item: int, free_shipping: int}
     */
    private function maxVouchers(): array
    {
        /** @var array<string, mixed> $raw */
        $raw = (array) $this->settings->get('promo.max_vouchers', ['item' => 1, 'free_shipping' => 1]);

        return [
            'item' => max(0, (int) ($raw['item'] ?? 1)),
            'free_shipping' => max(0, (int) ($raw['free_shipping'] ?? 1)),
        ];
    }
}
