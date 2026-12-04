<?php

use App\Models\User;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Checkout\Contracts\CodEligibilityCheck;
use App\Modules\Checkout\Domain\CodRejectionReason;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\PaymentMethod;
use Database\Seeders\SettingsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

// Story 5.3 — Kelayakan COD (AC-5.5, FR-013, BRULE-09)

function codContext(array $overrides = []): array
{
    return array_merge([
        'area_code' => 'AREA-COD-1',
        'total' => 200_000,
        'product_ids' => [],
        'customer_id' => null,
    ], $overrides);
}

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
});

it('allows COD when every rule is satisfied', function () {
    $result = app(CodEligibilityCheck::class)->evaluate(codContext());

    expect($result->available)->toBeTrue()
        ->and($result->reasons)->toBeEmpty();
});

it('rejects COD outside the covered areas', function () {
    $result = app(CodEligibilityCheck::class)->evaluate(codContext(['area_code' => 'AREA-LUAR']));

    expect($result->available)->toBeFalse()
        ->and($result->reasons)->toContain(CodRejectionReason::AreaNotCovered);
});

it('rejects COD above the maximum order value from settings', function () {
    $max = (int) app(Settings::class)->get('cod.max_order_value');

    $result = app(CodEligibilityCheck::class)->evaluate(codContext(['total' => $max + 1]));

    expect($result->available)->toBeFalse()
        ->and($result->reasons)->toContain(CodRejectionReason::AboveMaxValue);

    expect(app(CodEligibilityCheck::class)->evaluate(codContext(['total' => $max]))->available)->toBeTrue();
});

it('rejects COD when a product is not cod eligible', function () {
    $eligible = Product::factory()->create();
    $ineligible = Product::factory()->create(['cod_eligible' => false]);

    $result = app(CodEligibilityCheck::class)->evaluate(codContext([
        'product_ids' => [$eligible->id, $ineligible->id],
    ]));

    expect($result->available)->toBeFalse()
        ->and($result->reasons)->toContain(CodRejectionReason::ProductNotEligible);
});

it('rejects COD when the customer has too many failed deliveries', function () {
    $customer = User::factory()->create();
    $maxFailed = (int) app(Settings::class)->get('cod.max_failed_history');
    $windowDays = (int) app(Settings::class)->get('cod.failed_window_days');

    Order::factory()->count($maxFailed)->create([
        'customer_id' => $customer->id,
        'status' => OrderStatus::DeliveryFailed,
        'payment_method' => PaymentMethod::Cod,
        'placed_at' => now()->subDays(max(1, $windowDays - 1)),
    ]);

    $result = app(CodEligibilityCheck::class)->evaluate(codContext(['customer_id' => $customer->id]));

    expect($result->available)->toBeFalse()
        ->and($result->reasons)->toContain(CodRejectionReason::TooManyFailedDeliveries);
});

it('ignores failed deliveries outside the settings window', function () {
    $customer = User::factory()->create();
    $maxFailed = (int) app(Settings::class)->get('cod.max_failed_history');
    $windowDays = (int) app(Settings::class)->get('cod.failed_window_days');

    Order::factory()->count($maxFailed)->create([
        'customer_id' => $customer->id,
        'status' => OrderStatus::DeliveryFailed,
        'payment_method' => PaymentMethod::Cod,
        'placed_at' => now()->subDays($windowDays + 1),
    ]);

    expect(app(CodEligibilityCheck::class)->evaluate(codContext(['customer_id' => $customer->id]))->available)
        ->toBeTrue();
});

it('exposes rejection reasons as serialisable props', function () {
    $result = app(CodEligibilityCheck::class)->evaluate(codContext(['area_code' => 'AREA-LUAR']));
    $payload = $result->toArray();

    expect($payload['available'])->toBeFalse()
        ->and($payload['reasons'][0]['code'])->toBe('area_not_covered')
        ->and($payload['reasons'][0]['message'])->toBeString()
        ->and($payload['max_order_value'])->toBeInt();
});

it('renders the checkout COD summary with Inertia props', function () {
    $this->get(route('checkout.cod', ['area_code' => 'AREA-COD-1', 'total' => 100_000]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/checkout/cod')
            ->where('eligibility.available', true)
        );

    $this->get(route('checkout.cod', ['area_code' => 'AREA-LUAR', 'total' => 100_000]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/checkout/cod')
            ->where('eligibility.available', false)
            ->where('eligibility.reasons.0.code', 'area_not_covered')
        );
});
