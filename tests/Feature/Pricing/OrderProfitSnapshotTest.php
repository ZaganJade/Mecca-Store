<?php

use App\Models\User;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Order\Actions\OpenOrder;
use App\Modules\Order\Domain\Events\OrderPlaced;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Pricing\Actions\PublishHppVersion;
use App\Modules\Pricing\Contracts\HppLookup;
use App\Modules\Pricing\Contracts\ProfitSnapshots;
use App\Modules\Pricing\Domain\HppComponentType;
use App\Modules\Pricing\Domain\OrderProfitSnapshot;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;

// Story 10.4 — Profit Snapshot Order (AC-10.6, AC-10.7, AC-10.8)

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
    $this->owner = User::factory()->owner()->create();
    $this->variant = ProductVariant::factory()->create(['price_retail' => 150_000]);
});

function publishHpp(ProductVariant $variant, User $owner, bool $complete = true): void
{
    $components = [
        ['component' => HppComponentType::Bahan, 'amount' => 60_000],
        ['component' => HppComponentType::TenagaKerja, 'amount' => 15_000],
        ['component' => HppComponentType::Packaging, 'amount' => 5_000],
    ];

    if ($complete) {
        $components[] = ['component' => HppComponentType::Aksesori, 'amount' => 0];
    }

    app(PublishHppVersion::class)->handle($variant, $components, now()->subMinute()->toImmutable(), $owner);
}

/**
 * Contoh transaksi PRD §12A: 2 item @Rp150.000, voucher Rp30.000, ongkir dibayar Rp15.000.
 */
function placePrdExampleOrder(ProductVariant $variant, ?int $unitHpp = 80_000): Order
{
    return app(OpenOrder::class)->handle([
        'customer_name' => 'Pelanggan', 'customer_email' => 'p@example.test', 'payment_method' => PaymentMethod::Online,
        'subtotal' => 300_000, 'discount_total' => 30_000, 'shipping_fee' => 15_000, 'total' => 285_000,
    ], [[
        'product_variant_id' => $variant->id, 'sku' => $variant->sku, 'product_name' => 'Produk',
        'quantity' => 2, 'unit_price' => 150_000, 'discount_amount' => 30_000, 'line_total' => 270_000,
        'unit_hpp' => $unitHpp,
    ]]);
}

it('AC-10.6 captures a DAT-19 snapshot when an order is placed', function () {
    publishHpp($this->variant, $this->owner);
    $order = placePrdExampleOrder($this->variant);

    expect(OrderProfitSnapshot::query()->where('order_id', $order->id)->sole())
        ->item_revenue->toBe(270_000)
        ->promo_discount->toBe(30_000)
        ->hpp_total->toBe(160_000)
        ->hpp_complete->toBeTrue()
        ->shipping_charged->toBe(15_000)
        ->shipping_actual->toBeNull()
        ->payment_fee->toBeNull()
        ->is_complete->toBeFalse();
});

it('AC-10.6 keeps the price and discount snapshot on the order', function () {
    publishHpp($this->variant, $this->owner);
    $order = placePrdExampleOrder($this->variant);

    app(ProfitSnapshots::class)->recordPaymentFee($order->id, 4_000);

    expect($order->refresh())->total->toBe(285_000)->discount_total->toBe(30_000)
        ->and($order->items()->sole())->unit_price->toBe(150_000)->unit_hpp->toBe(80_000);
});

it('AC-10.7 computes contribution profit for the PRD Paid example', function () {
    publishHpp($this->variant, $this->owner);
    $order = placePrdExampleOrder($this->variant);
    $snapshots = app(ProfitSnapshots::class);

    $snapshots->recordPaymentFee($order->id, 4_000);
    $snapshot = $snapshots->recordActualShipping($order->id, 18_000);

    expect($snapshot)
        ->item_revenue->toBe(270_000)
        ->hpp_total->toBe(160_000)
        ->contribution_profit->toBe(103_000)
        ->is_complete->toBeTrue();
});

it('AC-10.7 computes contribution profit for the PRD partial refund example', function () {
    publishHpp($this->variant, $this->owner);
    $order = placePrdExampleOrder($this->variant);
    $snapshots = app(ProfitSnapshots::class);
    $snapshots->recordPaymentFee($order->id, 4_000);
    $snapshots->recordActualShipping($order->id, 18_000);

    // 1 item diretur alasan pelanggan, direstock, refund Rp135.000 (diskon teralokasi Rp15.000).
    $snapshot = $snapshots->applyRefund($order->id, 135_000, 80_000);

    expect($snapshot->item_revenue - $snapshot->refunded_item_amount)->toBe(135_000)
        ->and($snapshot->hpp_total - $snapshot->reversed_hpp)->toBe(80_000)
        ->and($snapshot->contribution_profit)->toBe(48_000);
});

it('AC-10.7 does not count subsidised shipping twice and never makes shipping cost negative', function () {
    publishHpp($this->variant, $this->owner);
    $order = placePrdExampleOrder($this->variant);
    $snapshots = app(ProfitSnapshots::class);
    $snapshots->recordPaymentFee($order->id, 4_000);

    expect($snapshots->recordActualShipping($order->id, 10_000)->contribution_profit)->toBe(106_000)
        ->and($snapshots->recordActualShipping($order->id, 35_000, subsidy: 20_000)->contribution_profit)->toBe(86_000);
});

it('AC-10.8 labels profit as estimate when HPP components are incomplete', function () {
    publishHpp($this->variant, $this->owner, complete: false);
    $order = placePrdExampleOrder($this->variant);
    $snapshots = app(ProfitSnapshots::class);
    $snapshots->recordPaymentFee($order->id, 4_000);
    $snapshot = $snapshots->recordActualShipping($order->id, 18_000);

    expect($snapshot)->hpp_complete->toBeFalse()->is_complete->toBeFalse();
});

it('AC-10.8 labels profit as estimate when an item has no HPP snapshot', function () {
    $order = placePrdExampleOrder($this->variant, unitHpp: null);

    expect(OrderProfitSnapshot::query()->sole())
        ->hpp_total->toBe(0)
        ->hpp_complete->toBeFalse()
        ->is_complete->toBeFalse();
});

it('captures only one snapshot per order', function () {
    $order = placePrdExampleOrder($this->variant);

    app(ProfitSnapshots::class)->capture($order->id);
    app(ProfitSnapshots::class)->capture($order->id);

    expect(OrderProfitSnapshot::query()->where('order_id', $order->id)->count())->toBe(1);
});

it('returns a snapshot created by another worker during capture without replacing its costs', function () {
    Event::fake([OrderPlaced::class]);
    $order = placePrdExampleOrder($this->variant);
    $otherWorker = app(ProfitSnapshots::class);

    $this->mock(HppLookup::class)->shouldReceive('effectiveAt')->once()->andReturnUsing(function () use ($otherWorker, $order): array {
        $otherWorker->recordPaymentFee($order->id, 4_000);

        return [];
    });

    $snapshot = app(ProfitSnapshots::class)->capture($order->id);

    expect($snapshot->id)->toBe(OrderProfitSnapshot::query()->sole()->id)
        ->and($snapshot->payment_fee)->toBe(4_000);
});

it('shows the profit snapshot to the owner only on the admin order page', function () {
    publishHpp($this->variant, $this->owner);
    $order = placePrdExampleOrder($this->variant);
    app(ProfitSnapshots::class)->recordPaymentFee($order->id, 4_000);

    $this->actingAs($this->owner)
        ->get(route('admin.orders.show', $order))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/order/show')
            ->where('profit.contribution_profit', 106_000)
            ->where('profit.is_complete', false)
        );

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.orders.show', $order))
        ->assertInertia(fn (Assert $page) => $page->where('profit', null));
});
