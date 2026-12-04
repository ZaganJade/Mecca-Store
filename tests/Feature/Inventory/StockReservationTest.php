<?php

use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Contracts\StockReservations;
use App\Modules\Inventory\Domain\InsufficientStock;
use App\Modules\Inventory\Domain\ReservationStatus;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Inventory\Domain\StockReservation;
use App\Modules\Inventory\Infrastructure\StockReservationService;
use App\Modules\Inventory\Jobs\ReleaseExpiredReservations;
use Illuminate\Support\Carbon;

// Story 4.2 — Reservasi Stok dengan Expiry (AC-4.2, AC-4.3, AC-4.6)

beforeEach(function () {
    $this->variant = ProductVariant::factory()->create();
    StockBalance::factory()->create([
        'product_variant_id' => $this->variant->id,
        'on_hand' => 10,
        'reserved' => 0,
    ]);
    $this->reservations = app(StockReservations::class);
});

it('reserves stock and reduces availability', function () {
    $this->reservations->reserve(1001, [$this->variant->id => 3], Carbon::now()->addMinutes(30));

    $balance = StockBalance::query()->where('product_variant_id', $this->variant->id)->sole();

    expect($balance->reserved)->toBe(3)
        ->and($balance->available())->toBe(7);

    $this->assertDatabaseHas('stock_reservations', [
        'order_id' => 1001,
        'product_variant_id' => $this->variant->id,
        'quantity' => 3,
        'status' => 'active',
    ]);
    $this->assertDatabaseHas('stock_movements', [
        'product_variant_id' => $this->variant->id,
        'type' => 'RESERVE',
        'quantity' => 3,
    ]);
});

it('is idempotent for the same order', function () {
    $expires = Carbon::now()->addMinutes(30);

    $this->reservations->reserve(1002, [$this->variant->id => 2], $expires);
    $this->reservations->reserve(1002, [$this->variant->id => 2], $expires);

    expect(StockBalance::query()->where('product_variant_id', $this->variant->id)->sole()->reserved)->toBe(2);
    $this->assertDatabaseCount('stock_reservations', 1);
    $this->assertDatabaseCount('stock_movements', 1);
});

it('rejects reservation above available stock', function () {
    expect(fn () => $this->reservations->reserve(
        1003,
        [$this->variant->id => 11],
        Carbon::now()->addMinutes(30),
    ))->toThrow(InsufficientStock::class);

    $this->assertDatabaseCount('stock_reservations', 0);
    $this->assertDatabaseCount('stock_movements', 0);
});

it('prevents overselling when a second order takes the same stock', function () {
    $this->reservations->reserve(1004, [$this->variant->id => 8], Carbon::now()->addMinutes(30));

    expect(fn () => $this->reservations->reserve(
        1005,
        [$this->variant->id => 5],
        Carbon::now()->addMinutes(30),
    ))->toThrow(InsufficientStock::class);

    expect(StockBalance::query()->where('product_variant_id', $this->variant->id)->sole()->available())->toBe(2);
});

it('releases reservations on cancellation and is idempotent', function () {
    $this->reservations->reserve(1006, [$this->variant->id => 4], Carbon::now()->addMinutes(30));

    $this->reservations->release(1006, 'cancelled');
    $this->reservations->release(1006, 'cancelled');

    $balance = StockBalance::query()->where('product_variant_id', $this->variant->id)->sole();
    expect($balance->reserved)->toBe(0)
        ->and($balance->available())->toBe(10);

    expect(StockReservation::query()->where('order_id', 1006)->sole()->status)->toBe(ReservationStatus::Released);
    $this->assertDatabaseCount('stock_movements', 2);
});

it('commits a reservation as an OUT movement', function () {
    $this->reservations->reserve(1007, [$this->variant->id => 3], Carbon::now()->addMinutes(30));
    $this->reservations->commit(1007);

    $balance = StockBalance::query()->where('product_variant_id', $this->variant->id)->sole();

    expect($balance->on_hand)->toBe(7)
        ->and($balance->reserved)->toBe(0)
        ->and($balance->available())->toBe(7);

    expect(StockReservation::query()->where('order_id', 1007)->sole()->status)->toBe(ReservationStatus::Consumed);
    $this->assertDatabaseHas('stock_reservations', ['order_id' => 1007, 'status' => 'consumed']);
    $this->assertDatabaseHas('stock_movements', [
        'product_variant_id' => $this->variant->id,
        'type' => 'OUT',
        'quantity' => 3,
    ]);
});

it('releases only expired reservations from the job', function () {
    $other = ProductVariant::factory()->create();
    StockBalance::factory()->create(['product_variant_id' => $other->id, 'on_hand' => 5, 'reserved' => 0]);

    $this->reservations->reserve(1008, [$this->variant->id => 2], Carbon::now()->subMinute());
    $this->reservations->reserve(1009, [$other->id => 2], Carbon::now()->addHour());

    app(ReleaseExpiredReservations::class)->handle(app(StockReservationService::class));

    expect(StockReservation::query()->where('order_id', 1008)->sole()->status)->toBe(ReservationStatus::Released)
        ->and(StockReservation::query()->where('order_id', 1009)->sole()->status)->toBe(ReservationStatus::Active);

    expect(StockBalance::query()->where('product_variant_id', $this->variant->id)->sole()->reserved)->toBe(0)
        ->and(StockBalance::query()->where('product_variant_id', $other->id)->sole()->reserved)->toBe(2);
});
