<?php

use App\Models\User;
use App\Modules\Checkout\Domain\Cart;
use App\Modules\Checkout\Domain\CartItem;
use App\Modules\Checkout\Domain\CheckoutAttempt;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CartCatalogFixtures;

beforeEach(fn () => CartCatalogFixtures::seed());

// Story 3.1 — Cart Tamu dan Akun (AC-3.1, AC-3.2, AC-3.3, AC-3.6)

/**
 * @return array<string, mixed>
 */
function story31CartProps(TestResponse $response): array
{
    /** @var array{props: array<string, mixed>} $page */
    $page = $response->viewData('page');

    return $page['props'];
}

it('AC-3.1 menambahkan SKU aktif dengan jumlah lebih dari nol ke cart tamu', function () {
    $response = $this->post('/cart/items', [
        'product_variant_id' => 1,
        'quantity' => 2,
    ]);

    $response->assertRedirect('/cart');

    $cart = Cart::query()->sole();

    expect($cart->user_id)->toBeNull()
        ->and($cart->guest_token)->not->toBeNull();

    $item = $cart->items()->sole();

    expect($item->product_variant_id)->toBe(1)
        ->and($item->qty)->toBe(2)
        ->and($item->unit_price)->toBe(289_000);

    $this->get('/cart')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/cart/index')
            ->has('cart.lines', 1)
            ->where('cart.lines.0.sku', 'DBP-MAROON-M')
            ->where('cart.lines.0.name', 'Dress Batik Parang')
            ->where('cart.lines.0.qty', 2)
            ->where('cart.lines.0.unit_price', 289_000)
            ->where('cart.lines.0.subtotal', 578_000)
            ->where('cart.item_count', 2)
            ->where('cart.subtotal', 578_000)
            ->where('max_qty', CartItem::MAX_QTY)
        );
});

it('AC-3.1 menolak jumlah nol dan SKU yang tidak aktif', function () {
    $this->post('/cart/items', [
        'product_variant_id' => 1,
        'quantity' => 0,
    ])->assertSessionHasErrors('quantity');

    // Fixture SKU nonaktif pada implementasi progresif Catalog (AD-14).
    $this->post('/cart/items', [
        'product_variant_id' => 6,
        'quantity' => 1,
    ])->assertSessionHasErrors('product_variant_id');

    expect(CartItem::query()->count())->toBe(0);
});

it('AC-3.2 menggabungkan SKU yang sama menjadi satu baris', function () {
    $this->post('/cart/items', [
        'product_variant_id' => 1,
        'quantity' => 1,
    ])->assertRedirect('/cart');

    $this->post('/cart/items', [
        'product_variant_id' => 1,
        'quantity' => 2,
    ])->assertRedirect('/cart');

    $items = CartItem::query()->get();

    expect($items)->toHaveCount(1)
        ->and($items->first()->qty)->toBe(3)
        ->and($items->first()->unit_price)->toBe(289_000);

    $this->get('/cart')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('cart.lines', 1)
            ->where('cart.lines.0.qty', 3)
            ->where('cart.subtotal', 867_000)
        );
});

it('AC-3.3 mengubah jumlah item dan menghitung ulang subtotal di server', function () {
    $this->post('/cart/items', [
        'product_variant_id' => 1,
        'quantity' => 2,
    ]);

    $item = CartItem::query()->sole();

    $this->patch("/cart/items/{$item->id}", ['quantity' => 3])
        ->assertRedirect('/cart');

    expect($item->fresh()->qty)->toBe(3);

    $this->get('/cart')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('cart.lines.0.qty', 3)
            ->where('cart.lines.0.subtotal', 867_000)
            ->where('cart.item_count', 3)
            ->where('cart.subtotal', 867_000)
        );
});

it('AC-3.3 menghapus item dari cart', function () {
    $this->post('/cart/items', [
        'product_variant_id' => 1,
        'quantity' => 2,
    ]);

    $item = CartItem::query()->sole();

    $this->delete("/cart/items/{$item->id}")->assertRedirect('/cart');

    expect(CartItem::query()->count())->toBe(0);

    $this->get('/cart')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('cart.lines', 0)
            ->where('cart.item_count', 0)
            ->where('cart.subtotal', 0)
        );
});

it('menolak perubahan item milik cart lain', function () {
    $otherCart = Cart::factory()->create();
    $otherItem = CartItem::factory()->for($otherCart)->create();

    $this->patch("/cart/items/{$otherItem->id}", ['quantity' => 5])
        ->assertNotFound();

    $this->delete("/cart/items/{$otherItem->id}")->assertNotFound();

    expect($otherItem->fresh()->qty)->toBe(1);
});

it('AC-3.6 menghubungkan cart tamu ke akun saat login', function () {
    $this->withSession(['cart_token' => 'guest-token-123']);

    $this->post('/cart/items', [
        'product_variant_id' => 1,
        'quantity' => 2,
    ]);

    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);

    $cart = Cart::query()->where('user_id', $user->id)->sole();

    expect($cart->guest_token)->toBeNull()
        ->and($cart->items()->sole()->qty)->toBe(2)
        ->and(Cart::query()->where('guest_token', 'guest-token-123')->exists())->toBeFalse()
        ->and(session('cart_token'))->toBeNull();
});

it('AC-3.6 menggabungkan qty SKU yang sama saat cart tamu dihubungkan ke akun', function () {
    $user = User::factory()->create();
    $userCart = Cart::factory()->forUser($user->id)->create();

    CartItem::factory()->for($userCart)->create([
        'product_variant_id' => 1,
        'qty' => 2,
    ]);

    $this->withSession(['cart_token' => 'guest-token-merge']);

    $guestCart = Cart::factory()->create(['guest_token' => 'guest-token-merge']);

    CartItem::factory()->for($guestCart)->create([
        'product_variant_id' => 1,
        'qty' => 3,
    ]);
    CartItem::factory()->for($guestCart)->create([
        'product_variant_id' => 3,
        'qty' => 1,
        'unit_price' => 149_000,
    ]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);

    $items = $userCart->items()->get()->keyBy('product_variant_id');

    expect($items)->toHaveCount(2)
        ->and($items[1]->qty)->toBe(5)
        ->and($items[3]->qty)->toBe(1)
        ->and($items[3]->unit_price)->toBe(149_000)
        ->and(Cart::query()->where('guest_token', 'guest-token-merge')->exists())->toBeFalse();
});

it('AC-3.6 tetap login dan menggabungkan cart bila cart tamu punya percobaan checkout', function () {
    // Tamu sudah pernah review/checkout (checkout_attempts menahan cart lewat FK
    // restrict), lalu login ke akun yang sudah punya cart.
    $user = User::factory()->create();
    $userCart = Cart::factory()->forUser($user->id)->create();
    CartItem::factory()->for($userCart)->create(['product_variant_id' => 1, 'qty' => 1]);

    $this->withSession(['cart_token' => 'guest-token-attempt']);

    $guestCart = Cart::factory()->create(['guest_token' => 'guest-token-attempt']);
    CartItem::factory()->for($guestCart)->create(['product_variant_id' => 1, 'qty' => 2]);
    CheckoutAttempt::factory()->create(['cart_id' => $guestCart->id]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect();

    $this->assertAuthenticatedAs($user);

    expect($userCart->items()->sole()->qty)->toBe(3)
        ->and(Cart::query()->whereKey($guestCart->id)->exists())->toBeFalse()
        ->and(CheckoutAttempt::query()->where('cart_id', $guestCart->id)->exists())->toBeFalse();
});
