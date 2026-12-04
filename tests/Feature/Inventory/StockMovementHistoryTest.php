<?php

use App\Models\User;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Actions\RecordStockMovement;
use App\Modules\Inventory\Domain\StockMovement;
use App\Modules\Inventory\Domain\StockMovementType;
use Inertia\Testing\AssertableInertia as Assert;
use LogicException;

// Story 9.1 — Riwayat Movement Stok (AC-9.1, AC-9.2, AC-9.6)

it('renders the movement history with filters', function () {
    $user = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create(['sku' => 'MCK-HIST-01']);
    $action = app(RecordStockMovement::class);
    $action->handle($variant->id, StockMovementType::In, 10, reason: 'Stok awal');
    $action->handle($variant->id, StockMovementType::Out, 2, reason: 'Penjualan');

    $this->actingAs($user)
        ->get(route('admin.stock.movements'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/inventory/movements')
            ->has('movements.data', 2)
        );

    $this->actingAs($user)
        ->get(route('admin.stock.movements', ['type' => 'OUT']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('movements.data', 1)
            ->where('movements.data.0.type', 'OUT')
        );

    $this->actingAs($user)
        ->get(route('admin.stock.movements', ['q' => 'HIST-01']))
        ->assertInertia(fn (Assert $page) => $page->has('movements.data', 2));
});

it('keeps movement rows append-only', function () {
    $variant = ProductVariant::factory()->create();
    app(RecordStockMovement::class)->handle($variant->id, StockMovementType::In, 5);

    $movement = StockMovement::query()->sole();

    expect(fn () => $movement->update(['reason' => 'diubah']))
        ->toThrow(LogicException::class);

    expect(fn () => $movement->delete())
        ->toThrow(LogicException::class);

    $this->assertDatabaseHas('stock_movements', ['id' => $movement->id, 'quantity' => 5]);
});

it('keeps balances non-negative on every movement path', function () {
    $variant = ProductVariant::factory()->create();
    $action = app(RecordStockMovement::class);
    $action->handle($variant->id, StockMovementType::In, 1);

    expect(fn () => $action->handle($variant->id, StockMovementType::Adjust, -2))
        ->toThrow(DomainException::class);

    $movement = $action->handle($variant->id, StockMovementType::Adjust, -1, reason: 'Koreksi');

    expect($movement->balance_after)->toBe(0);
});
