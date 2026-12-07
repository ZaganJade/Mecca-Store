<?php

namespace Tests\Support;

use App\Models\User;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Checkout\Actions\AddItemToCart;
use App\Modules\Checkout\Domain\Cart;
use App\Modules\Inventory\Domain\StockBalance;
use Tests\TestCase;

final class CheckoutFixtures
{
    public static function cart(TestCase $test, ?User $user = null, int $quantity = 1): ProductVariant
    {
        $variant = ProductVariant::factory()->create(['price_retail' => 100_000, 'weight_gram' => 1001]);
        StockBalance::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 50]);
        if ($user !== null) {
            $test->actingAs($user);
            $cart = Cart::query()->create(['user_id' => $user->id]);
        } else {
            $test->withSession(['cart_token' => 'checkout-fixture']);
            $cart = Cart::query()->create(['guest_token' => 'checkout-fixture']);
        }
        app(AddItemToCart::class)->handle($cart, $variant->id, $quantity);

        return $variant;
    }

    /** @return array<string, string> */
    public static function address(?string $area = null): array
    {
        $settings = app(Settings::class);
        $postalAreas = $settings->get('shipping.postal_code_areas', []);
        $targetArea = $area ?? (string) $settings->get('shipping.origin_area');
        $postalCode = is_array($postalAreas) ? array_search($targetArea, $postalAreas, true) : false;

        return [
            'customer_email' => 'fixture@example.test', 'recipient_name' => 'Fixture',
            'phone' => '081200000000', 'address_line' => 'Alamat fixture', 'city' => 'Fixture',
            'province' => 'Fixture', 'postal_code' => (is_string($postalCode) || is_int($postalCode)) ? (string) $postalCode : '99999',
        ];
    }

    public static function review(TestCase $test, string $payment = 'online', ?string $area = null): string
    {
        $test->post(route('checkout.address'), self::address($area))->assertRedirect(route('checkout.show'))->assertSessionHasNoErrors();
        $test->post(route('checkout.shipping'), [
            'courier' => 'MOCK-REG', 'service' => 'REG', 'payment_method' => $payment,
        ])->assertRedirect(route('checkout.show'))->assertSessionHasNoErrors();

        return session('checkout.token');
    }
}
