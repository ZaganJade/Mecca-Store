<?php

use App\Modules\Administration\Contracts\Settings;
use App\Modules\Shipping\Contracts\ShipmentRequest;
use App\Modules\Shipping\Contracts\ShippingPort;
use App\Modules\Shipping\Contracts\ShippingQuoteRequest;
use App\Support\ProviderException;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
    Http::preventStrayRequests();
});

it('AC-5.4 quotes same and different areas from settings with ceiling kg and integer express prices', function (int $grams, int $kg) {
    $settings = app(Settings::class);
    $origin = $settings->get('shipping.origin_area');
    $fixture = $settings->get('shipping.mock_rates');
    $port = app(ShippingPort::class);

    foreach ([$origin => 'same_area_per_kg', 'AREA-OTHER' => 'other_area_per_kg'] as $area => $key) {
        $rates = $port->quote(new ShippingQuoteRequest($origin, $area, $grams, 100_000));
        $base = $kg * $fixture[$key];
        expect($rates)->toHaveCount(2)
            ->and($rates[0]->cost)->toBe($base)
            ->and($rates[1]->cost)->toBe(intdiv($base * $fixture['express_multiplier_bps'] + 5000, 10000))
            ->and($rates[0]->etdDays)->toBe($fixture['regular_etd_days']);
    }
    Http::assertNothingSent();
})->with([[1, 1], [1000, 1], [1001, 2], [2500, 3]]);

it('AC-5.4 uses updated settings and enabled couriers rather than hard-coded rates', function () {
    $fixture = app(Settings::class)->get('shipping.mock_rates');
    $fixture['same_area_per_kg']++;
    DB::table('settings')->where('key', 'shipping.mock_rates')->update(['value' => json_encode($fixture)]);
    DB::table('settings')->where('key', 'shipping.couriers')->update(['value' => json_encode(['MOCK-REG'])]);
    $origin = app(Settings::class)->get('shipping.origin_area');
    $rates = app(ShippingPort::class)->quote(new ShippingQuoteRequest($origin, $origin, 1000, 100_000));
    expect($rates)->toHaveCount(1)->and($rates[0]->cost)->toBe($fixture['same_area_per_kg']);
});

it('fails clearly for invalid or missing configuration without contacting a provider', function () {
    expect(fn () => app(ShippingPort::class)->quote(new ShippingQuoteRequest('origin', 'destination', 0, 0)))
        ->toThrow(ProviderException::class, 'shipping_invalid_input');
    DB::table('settings')->where('key', 'shipping.mock_rates')->delete();
    expect(fn () => app(ShippingPort::class)->quote(new ShippingQuoteRequest('origin', 'destination', 1, 0)))
        ->toThrow(ProviderException::class, 'shipping_not_configured');
    config(['services.shipping.driver' => 'not-installed']);
    expect(fn () => app(ShippingPort::class))->toThrow(ProviderException::class, 'shipping_driver_unavailable');
    Http::assertNothingSent();
});

it('returns the same mock AWB for retries of a shipment without outbound calls', function () {
    $port = app(ShippingPort::class);
    $origin = app(Settings::class)->get('shipping.origin_area');
    $rate = $port->quote(new ShippingQuoteRequest($origin, $origin, 1000, 100_000))[0];
    $request = new ShipmentRequest('ORD-FIXTURE', $rate, [
        'name' => 'Fixture', 'phone' => '000', 'address' => 'Fixture', 'area_code' => $origin, 'postal_code' => '00000',
    ], [['sku' => 'FIXTURE', 'quantity' => 1]], 'fixture-key');
    expect($port->createShipment($request)->awb)->toBe('MOCK-ORD-FIXTURE')
        ->and($port->createShipment($request)->awb)->toBe('MOCK-ORD-FIXTURE');
    Http::assertNothingSent();
});

it('backfills missing mock rates without replacing configured rates', function () {
    $migration = require database_path('migrations/2026_12_06_000010_shipping_backfill_mock_rates.php');
    $rates = DB::table('settings')->where('key', 'shipping.mock_rates');
    $rates->delete();
    $migration->up();

    $settings = app(Settings::class);
    $origin = $settings->get('shipping.origin_area');
    $request = new ShippingQuoteRequest($origin, $origin, 1000, 100_000);
    expect(app(ShippingPort::class)->quote($request))->toHaveCount(2);

    $configured = $settings->get('shipping.mock_rates');
    $configured['same_area_per_kg'] += 500;
    $rates->update(['value' => json_encode($configured, JSON_THROW_ON_ERROR)]);
    $migration->up();

    expect($settings->get('shipping.mock_rates'))->toBe($configured);
});
