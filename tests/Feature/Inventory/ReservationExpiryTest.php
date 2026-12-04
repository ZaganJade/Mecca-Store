<?php

use App\Modules\Administration\Contracts\Settings;
use App\Modules\Inventory\Infrastructure\ReservationExpiryPolicy;
use App\Modules\Inventory\Jobs\ReleaseExpiredReservations;
use App\Modules\Inventory\Contracts\StockReservations;
use App\Modules\Inventory\Domain\StockReservation;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Order\Domain\PaymentMethod;
use Database\Seeders\SettingsSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;

// Story 4.2 — Job expiry memakai key Settings (BRULE-04, T-O04)

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
});

it('menghitung expiry online dari checkout.online_payment_expiry_minutes', function () {
    $minutes = (int) app(Settings::class)->get('checkout.online_payment_expiry_minutes');
    $from = Carbon::parse('2026-12-04 10:00:00', 'UTC');

    $expiresAt = app(ReservationExpiryPolicy::class)->expiresAt(PaymentMethod::Online, $from);

    expect($expiresAt->equalTo($from->copy()->addMinutes($minutes)))->toBeTrue();
});

it('menghitung expiry COD dari checkout.cod_confirm_expiry_hours', function () {
    $hours = (int) app(Settings::class)->get('checkout.cod_confirm_expiry_hours');
    $from = Carbon::parse('2026-12-04 10:00:00', 'UTC');

    $expiresAt = app(ReservationExpiryPolicy::class)->expiresAt(PaymentMethod::Cod, $from);

    expect($expiresAt->equalTo($from->copy()->addHours($hours)))->toBeTrue();
});

it('mengikuti nilai Settings terbaru tanpa mengubah kode', function () {
    $policy = app(ReservationExpiryPolicy::class);

    expect($policy->minutesFor(PaymentMethod::Online))->toBe(60)
        ->and($policy->minutesFor(PaymentMethod::Cod))->toBe(24 * 60);

    $from = Carbon::parse('2026-12-04 10:00:00', 'UTC');

    expect($policy->expiresAt(PaymentMethod::Cod, $from)->equalTo($from->copy()->addHours(24)))->toBeTrue()
        ->and($policy->expiresAt(PaymentMethod::Online, $from)->equalTo($from->copy()->addMinutes(60)))->toBeTrue();
});

it('menjadwalkan job pelepasan reservasi tiap menit', function () {
    $events = collect(app(Schedule::class)->events());

    $scheduled = $events->first(
        fn ($event): bool => str_contains((string) $event->command, 'ReleaseExpiredReservations')
            || ($event->description ?? '') === ReleaseExpiredReservations::class,
    );

    expect($scheduled)->not->toBeNull()
        ->and($scheduled->expression)->toBe('* * * * *');
});

it('reserveForPaymentMethod memakai Settings saat membuat reservasi online dan COD', function () {
    $this->travelTo(Carbon::parse('2026-12-04 10:00:00', 'UTC'));
    $online = ProductVariant::factory()->create();
    $cod = ProductVariant::factory()->create();
    StockBalance::factory()->create(['product_variant_id' => $online->id, 'on_hand' => 10, 'reserved' => 0]);
    StockBalance::factory()->create(['product_variant_id' => $cod->id, 'on_hand' => 10, 'reserved' => 0]);

    $reservations = app(StockReservations::class);
    $reservations->reserveForPaymentMethod(9001, [$online->id => 2], PaymentMethod::Online);
    $reservations->reserveForPaymentMethod(9002, [$cod->id => 2], PaymentMethod::Cod);

    $onlineExpiry = StockReservation::query()->where('order_id', 9001)->sole()->expires_at;
    $codExpiry = StockReservation::query()->where('order_id', 9002)->sole()->expires_at;

    expect($onlineExpiry->equalTo(now()->addMinutes(60)))->toBeTrue()
        ->and($codExpiry->equalTo(now()->addHours(24)))->toBeTrue();
});
