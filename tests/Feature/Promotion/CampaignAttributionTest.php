<?php

use App\Modules\Analytics\Contracts\KpiReadModel;
use App\Modules\Analytics\Domain\KpiPeriod;
use App\Modules\Order\Actions\OpenOrder;
use App\Modules\Order\Contracts\OrderTransitions;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderTransition;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Promotion\Contracts\OrderAttribution;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

function campaignOrder(array $voucherCodes = []): Order
{
    return app(OpenOrder::class)->handle([
        'customer_name' => 'Fixture', 'customer_email' => 'fixture@example.test',
        'payment_method' => PaymentMethod::Online, 'subtotal' => 100000, 'total' => 100000,
        'voucher_codes' => $voucherCodes,
    ], [[
        'sku' => 'FIXTURE', 'product_name' => 'Fixture', 'quantity' => 1,
        'unit_price' => 100000, 'line_total' => 100000,
    ]]);
}

it('AC-13.4 captures campaign on a real web session and snapshots it at order creation', function () {
    $this->get('/?utm_source=instagram&utm_medium=social&utm_campaign=maroon')
        ->assertOk()->assertInertia(fn (Assert $page) => $page->component('welcome'));
    $this->get('/')->assertOk();

    $order = campaignOrder();
    expect($order->getAttribute('source'))->toBe('instagram')
        ->and($order->getAttribute('campaign'))->toBe('maroon');
    $this->assertDatabaseHas('attributions', ['order_id' => $order->id, 'source' => 'instagram']);

    $this->get('/?utm_source=facebook');
    expect($order->fresh()->getAttribute('source'))->toBe('instagram')
        ->and(campaignOrder()->getAttribute('source'))->toBe('facebook');
});

it('AC-13.5 uses Direct/Unknown when there is no attribution', function () {
    $order = campaignOrder();
    expect($order->getAttribute('source'))->toBe('Direct/Unknown');
    $this->assertDatabaseHas('attributions', ['order_id' => $order->id, 'source' => 'Direct/Unknown']);
});

it('SEC-05 rejects markup arrays oversized parameters and spreadsheet formulas', function (mixed $source) {
    $this->get('/?'.http_build_query(['utm_source' => $source]))->assertOk();
    expect(app(OrderAttribution::class)->current()->source)->toBe('Direct/Unknown');
})->with([['<script>alert(1)</script>'], [['nested']], [str_repeat('a', 201)], ['=HYPERLINK("https://evil.test")']]);

it('does not capture UTM on internal pages or replace valid attribution with invalid values', function () {
    $this->get('/?utm_source=instagram');
    $this->get('/?utm_source[]=bad&utm_medium=social');
    $this->get('/admin/analytics?utm_source=admin');
    expect(app(OrderAttribution::class)->current()->source)->toBe('instagram');
});

it('preserves the existing campaign snapshot when a later URL mixes invalid and valid values', function () {
    $this->get('/?utm_source=instagram&utm_medium=social&utm_campaign=spring');
    $this->get('/?utm_source[]=invalid&utm_medium=email&utm_campaign=summer');

    $attribution = app(OrderAttribution::class)->current();

    expect($attribution->source)->toBe('instagram')
        ->and($attribution->medium)->toBe('social')
        ->and($attribution->campaign)->toBe('spring');
});

it('AC-13.6 exposes per-order attribution and voucher recap without rewriting the snapshot', function () {
    $this->get('/?utm_source=tiktok&utm_campaign=launch&referral=creator-1');
    $order = campaignOrder(['LAUNCH']);
    expect($order->getAttribute('voucher_codes'))->toBe(['LAUNCH']);
    $port = app(OrderAttribution::class);
    $port->record($order->id, $port->current(), ['NOT-APPLIED']);
    $row = DB::table('attributions')->where('order_id', $order->id)->sole();
    expect($row->campaign)->toBe('launch')->and($row->referral)->toBe('creator-1')
        ->and(json_decode($row->voucher_codes, true))->toBe(['LAUNCH']);
});

it('AC-13.6 groups recognized orders by their actual source for analytics', function () {
    $this->seed(SettingsSeeder::class);
    foreach (['instagram', 'tiktok'] as $source) {
        $this->get('/?utm_source='.$source);
        $order = campaignOrder();
        app(OrderTransitions::class)->apply($order->id, OrderTransition::ConfirmPaid, Actor::system());
    }
    $sources = app(KpiReadModel::class)->summary(KpiPeriod::lastDays(7))->campaignSources;
    expect(array_column($sources, 'source'))->toBe(['instagram', 'tiktok'])
        ->and(array_sum(array_column($sources, 'orders')))->toBe(2);
});
