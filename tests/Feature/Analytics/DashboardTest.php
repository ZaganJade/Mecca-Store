<?php

use App\Models\User;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Order\Actions\OpenOrder;
use App\Modules\Order\Contracts\OrderTransitions;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderTransition;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Pricing\Contracts\ProfitSnapshots;
use Database\Seeders\SettingsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

// Story 14.2 — Dashboard KPI dan Drill Down (AC-14.1, AC-14.2, AC-14.6, AC-14.7)

beforeEach(fn () => $this->seed(SettingsSeeder::class));

/**
 * Contoh "Paid" PRD §12A: 2 item @150.000, voucher 30.000, ongkir dibayar 15.000.
 */
function paidPrdOrder(): Order
{
    $order = app(OpenOrder::class)->handle([
        'customer_name' => 'Pelanggan', 'customer_email' => 'p@example.test', 'payment_method' => PaymentMethod::Online,
        'subtotal' => 300_000, 'discount_total' => 30_000, 'shipping_fee' => 15_000, 'total' => 285_000,
    ], [[
        'sku' => 'LTC-MOSS-M', 'product_name' => 'Linen Trench Coat', 'quantity' => 2, 'unit_price' => 150_000,
        'discount_amount' => 30_000, 'line_total' => 270_000, 'unit_hpp' => 80_000,
    ]]);

    app(OrderTransitions::class)->apply($order->id, OrderTransition::ConfirmPaid, Actor::system());
    app(ProfitSnapshots::class)->recordPaymentFee($order->id, 4_000);
    app(ProfitSnapshots::class)->recordActualShipping($order->id, 18_000);

    return $order;
}

function kpi(Assert $page, string $key): ?array
{
    return collect($page->toArray()['props']['kpis'])->firstWhere('key', $key);
}

it('AC-14.1 shows the operational KPIs from the metric dictionary', function () {
    paidPrdOrder();
    // Belum dibayar dan dibatalkan tidak diakui.
    app(OpenOrder::class)->handle([
        'customer_name' => 'X', 'customer_email' => 'x@example.test', 'payment_method' => PaymentMethod::Online,
        'subtotal' => 999_000, 'total' => 999_000,
    ], [['sku' => 'X', 'product_name' => 'X', 'quantity' => 1, 'unit_price' => 999_000, 'line_total' => 999_000]]);

    $variant = ProductVariant::factory()->create();
    StockBalance::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 2]);
    StockBalance::factory()->soldOut()->create();

    $this->actingAs(User::factory()->owner()->create())
        ->get(route('admin.analytics'))
        ->assertOk()
        ->assertInertia(function (Assert $page) {
            $page->component('admin/analytics/dashboard')
                ->where('stock', ['low' => 1, 'out' => 1])
                ->where('top_products.0.sku', 'LTC-MOSS-M')
                ->where('top_products.0.quantity', 2)
                ->where('campaign_sources.0.source', 'Direct/Unknown')
                ->where('returns', null);

            expect(kpi($page, 'revenue')['value'])->toBe(270_000)
                ->and(kpi($page, 'orders')['value'])->toBe(1)
                ->and(kpi($page, 'aov')['value'])->toBe(270_000)
                ->and(kpi($page, 'hpp')['value'])->toBe(160_000)
                ->and(kpi($page, 'profit')['value'])->toBe(103_000);
        });
});

it('AC-14.2 filters by period and links KPIs to the supporting order list', function () {
    $order = paidPrdOrder();
    $order->forceFill(['placed_at' => now()->subDays(40)])->save();

    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->get(route('admin.analytics'))
        ->assertInertia(fn (Assert $page) => expect(kpi($page, 'orders')['value'])->toBe(0));

    $from = now()->subDays(45)->setTimezone('Asia/Jakarta')->format('Y-m-d');
    $to = now()->subDays(30)->setTimezone('Asia/Jakarta')->format('Y-m-d');

    $this->actingAs($owner)->get(route('admin.analytics', ['from' => $from, 'to' => $to]))
        ->assertInertia(function (Assert $page) use ($from, $to) {
            $page->where('period', ['from' => $from, 'to' => $to]);
            expect(kpi($page, 'orders')['value'])->toBe(1)
                ->and(kpi($page, 'revenue')['drill_url'])->toBe(route('admin.orders.index', ['from' => $from, 'to' => $to]));
        });

    $this->actingAs($owner)->get(route('admin.orders.index', ['from' => $from, 'to' => $to]))
        ->assertInertia(fn (Assert $page) => $page->has('orders', 1)->where('orders.0.order_number', $order->order_number));

    $this->actingAs($owner)->get(route('admin.analytics', ['from' => $to, 'to' => $from]))
        ->assertSessionHasErrors('to');
});

it('AC-14.6 renders the dashboard page used on smartphones', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.analytics'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/analytics/dashboard')->has('kpis'));

    expect(file_get_contents(resource_path('js/pages/admin/analytics/dashboard.tsx')))
        ->toContain('grid-cols-2')
        ->toContain('sm:table-cell');
});

it('AC-14.7 limits analytics to admin and owner, with HPP and profit for the owner only', function () {
    paidPrdOrder();

    $this->actingAs(User::factory()->create())->get(route('admin.analytics'))->assertForbidden();
    $this->actingAs(User::factory()->agent()->create())->get(route('admin.analytics'))->assertForbidden();

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.analytics'))
        ->assertInertia(function (Assert $page) {
            expect(kpi($page, 'revenue'))->not->toBeNull()
                ->and(kpi($page, 'hpp'))->toBeNull()
                ->and(kpi($page, 'profit'))->toBeNull();
        });
});
