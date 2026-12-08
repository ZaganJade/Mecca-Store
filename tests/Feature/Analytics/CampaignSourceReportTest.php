<?php

use App\Models\User;
use App\Modules\Order\Actions\OpenOrder;
use App\Modules\Order\Contracts\OrderTransitions;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderTransition;
use App\Modules\Order\Domain\PaymentMethod;
use Database\Seeders\SettingsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

// Story 14.3 — Laporan Sumber Campaign (AC-14.4, BRULE-24)

beforeEach(function () {
    $this->withoutVite();
    $this->seed(SettingsSeeder::class);
});

it('AC-14.4 reports integer revenue shares without overflowing', function () {
    campaignReportOrder(subtotal: 1_000_000_000_000_000);

    $this->actingAs(User::factory()->owner()->create())
        ->get(route('admin.analytics.campaign-sources'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('sources.0.revenue_share_bps', 10_000));
});

/**
 * Order diakui (paid) dengan snapshot harga default: 1 item Rp100.000.
 */
function campaignReportOrder(int $subtotal = 100_000, int $discount = 0, int $shipping = 0): Order
{
    $order = app(OpenOrder::class)->handle([
        'customer_name' => 'Pelanggan', 'customer_email' => 'report@example.test',
        'payment_method' => PaymentMethod::Online,
        'subtotal' => $subtotal, 'discount_total' => $discount,
        'shipping_fee' => $shipping, 'total' => $subtotal - $discount + $shipping,
    ], [[
        'sku' => 'REPORT-FIXTURE', 'product_name' => 'Fixture laporan', 'quantity' => 1,
        'unit_price' => $subtotal, 'discount_amount' => $discount,
        'line_total' => $subtotal - $discount,
    ]]);

    app(OrderTransitions::class)->apply($order->id, OrderTransition::ConfirmPaid, Actor::system());

    return $order;
}

it('AC-14.4 groups recognised orders by campaign source including Direct/Unknown', function () {
    // Order tanpa parameter attribution tetap tampil sebagai Direct/Unknown (BRULE-24).
    campaignReportOrder();

    $this->get('/?utm_source=instagram&utm_medium=social');
    campaignReportOrder();
    campaignReportOrder();

    // Order yang belum dibayar tidak diakui, jadi tidak masuk laporan.
    $this->get('/?utm_source=tiktok');
    app(OpenOrder::class)->handle([
        'customer_name' => 'Belum bayar', 'customer_email' => 'pending@example.test',
        'payment_method' => PaymentMethod::Online, 'subtotal' => 500_000, 'total' => 500_000,
    ], [[
        'sku' => 'PENDING', 'product_name' => 'Pending', 'quantity' => 1,
        'unit_price' => 500_000, 'line_total' => 500_000,
    ]]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.analytics.campaign-sources'))
        ->assertOk()
        ->assertInertia(function (Assert $page) {
            $page->component('admin/analytics/campaign-sources')
                ->where('totals', ['orders' => 3, 'revenue' => 300_000])
                ->where('sources', [
                    ['source' => 'instagram', 'orders' => 2, 'revenue' => 200_000, 'revenue_share_bps' => 6667, 'direct_unknown' => false],
                    ['source' => 'Direct/Unknown', 'orders' => 1, 'revenue' => 100_000, 'revenue_share_bps' => 3333, 'direct_unknown' => true],
                ]);
        });
});

it('AC-14.4 reports revenue on the same definition as the dashboard metric', function () {
    // Contoh "Paid" PRD §12A: omzet tanpa ongkir dan setelah diskon item.
    campaignReportOrder(subtotal: 300_000, discount: 30_000, shipping: 15_000);

    $this->actingAs(User::factory()->owner()->create())
        ->get(route('admin.analytics.campaign-sources'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('totals', ['orders' => 1, 'revenue' => 270_000])
            ->where('sources.0', [
                'source' => 'Direct/Unknown', 'orders' => 1, 'revenue' => 270_000,
                'revenue_share_bps' => 10_000, 'direct_unknown' => true,
            ]));
});

it('AC-14.4 filters the report by the Jakarta period', function () {
    $order = campaignReportOrder();
    $order->forceFill(['placed_at' => now()->subDays(40)])->save();

    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->get(route('admin.analytics.campaign-sources'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('totals', ['orders' => 0, 'revenue' => 0])
            ->where('sources', []));

    $from = now()->subDays(45)->setTimezone('Asia/Jakarta')->format('Y-m-d');
    $to = now()->subDays(30)->setTimezone('Asia/Jakarta')->format('Y-m-d');

    $this->actingAs($owner)
        ->get(route('admin.analytics.campaign-sources', ['from' => $from, 'to' => $to]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('period', ['from' => $from, 'to' => $to])
            ->where('totals', ['orders' => 1, 'revenue' => 100_000]));

    $this->actingAs($owner)
        ->get(route('admin.analytics.campaign-sources', ['from' => $to, 'to' => $from]))
        ->assertSessionHasErrors('to');
});

it('AC-14.4 limits the report to admin and owner and keeps the page usable on phones', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.analytics.campaign-sources'))->assertForbidden();
    $this->actingAs(User::factory()->agent()->create())->get(route('admin.analytics.campaign-sources'))->assertForbidden();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.analytics.campaign-sources'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/analytics/campaign-sources')
            ->where('sources', []));

    expect(file_get_contents(resource_path('js/pages/admin/analytics/campaign-sources.tsx')))
        ->toContain('grid-cols-2')
        ->toContain('sm:table-cell')
        ->toContain('Direct/Unknown');
});
