<?php

use App\Models\User;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Actions\RecordStockMovement;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Inventory\Domain\StockMovementType;
use Inertia\Testing\AssertableInertia as Assert;

// Story 4.1 — Saldo Stok dan Movement Dasar (AC-4.1, AC-4.4, AC-4.7)

it('never reports negative available stock', function () {
    $balance = StockBalance::factory()->create(['on_hand' => 3, 'reserved' => 5]);

    expect($balance->available())->toBe(0);
});

it('records IN and OUT movements and updates the balance', function () {
    $variant = ProductVariant::factory()->create();
    $action = app(RecordStockMovement::class);

    $in = $action->handle($variant->id, StockMovementType::In, 10, reason: 'Stok awal');
    expect($in->balance_after)->toBe(10);

    $out = $action->handle($variant->id, StockMovementType::Out, 4, reason: 'Penjualan');
    expect($out->balance_after)->toBe(6);

    $balance = StockBalance::query()->where('product_variant_id', $variant->id)->sole();
    expect($balance->on_hand)->toBe(6)
        ->and($balance->reserved)->toBe(0)
        ->and($balance->available())->toBe(6);

    $this->assertDatabaseCount('stock_movements', 2);
});

it('rejects OUT above on hand without changing the balance', function () {
    $variant = ProductVariant::factory()->create();
    StockBalance::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 2, 'reserved' => 0]);

    expect(fn () => app(RecordStockMovement::class)
        ->handle($variant->id, StockMovementType::Out, 3))
        ->toThrow(DomainException::class);

    expect(StockBalance::query()->where('product_variant_id', $variant->id)->sole()->on_hand)->toBe(2);
    $this->assertDatabaseCount('stock_movements', 0);
});

it('rejects a movement that would remove reserved stock', function (StockMovementType $type, int $quantity) {
    $variant = ProductVariant::factory()->create();
    $balance = StockBalance::factory()->create([
        'product_variant_id' => $variant->id,
        'on_hand' => 5,
        'reserved' => 4,
    ]);

    expect(fn () => app(RecordStockMovement::class)->handle($variant->id, $type, $quantity))
        ->toThrow(DomainException::class);

    $balance->refresh();
    expect($balance->on_hand)->toBe(5)
        ->and($balance->reserved)->toBe(4)
        ->and($balance->available())->toBe(1);
    $this->assertDatabaseCount('stock_movements', 0);
})->with([
    'OUT' => [StockMovementType::Out, 2],
    'ADJUST' => [StockMovementType::Adjust, -2],
]);

it('reserves and releases stock against the available quantity', function () {
    $variant = ProductVariant::factory()->create();
    $action = app(RecordStockMovement::class);
    $action->handle($variant->id, StockMovementType::In, 5);

    $action->handle($variant->id, StockMovementType::Reserve, 2);
    $balance = StockBalance::query()->where('product_variant_id', $variant->id)->sole();
    expect($balance->reserved)->toBe(2)->and($balance->available())->toBe(3);

    expect(fn () => $action->handle($variant->id, StockMovementType::Reserve, 4))
        ->toThrow(DomainException::class);

    $action->handle($variant->id, StockMovementType::Release, 2);
    expect(StockBalance::query()->where('product_variant_id', $variant->id)->sole()->available())->toBe(5);
});

it('renders the admin stock page with search', function () {
    $user = User::factory()->admin()->create();
    $wanted = ProductVariant::factory()->create(['sku' => 'MCK-STOK-01']);
    $other = ProductVariant::factory()->create(['sku' => 'MCK-LAIN-02']);
    StockBalance::factory()->create(['product_variant_id' => $wanted->id]);
    StockBalance::factory()->create(['product_variant_id' => $other->id]);

    $this->actingAs($user)
        ->get(route('admin.stock.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/inventory/index')
            ->has('balances', 2)
        );

    $this->actingAs($user)
        ->get(route('admin.stock.index', ['q' => 'STOK-01']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('balances', 1)
            ->where('balances.0.sku', 'MCK-STOK-01')
        );
});

it('denies customers access to the admin stock page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.stock.index'))
        ->assertForbidden();
});
