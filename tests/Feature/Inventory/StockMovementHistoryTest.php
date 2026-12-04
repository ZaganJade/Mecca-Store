<?php

use App\Models\User;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Actions\RecordStockMovement;
use App\Modules\Inventory\Domain\StockMovement;
use App\Modules\Inventory\Domain\StockMovementType;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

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

it('denies customers access to stock movement history', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.stock.movements'))
        ->assertForbidden();
});

it('filters movements using the start and end of a Jakarta day', function () {
    $variant = ProductVariant::factory()->create();
    $action = app(RecordStockMovement::class);

    foreach ([
        '2026-12-03 16:59:59' => 'Sebelum periode',
        '2026-12-03 17:00:00' => 'Awal periode',
        '2026-12-04 16:59:59' => 'Akhir periode',
        '2026-12-04 17:00:00' => 'Setelah periode',
    ] as $time => $reason) {
        $this->travelTo(Carbon::parse($time, 'UTC'), function () use ($variant, $action, $reason) {
            $action->handle($variant->id, StockMovementType::In, 1, reason: $reason);
        });
    }

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.stock.movements', ['from' => '2026-12-04', 'to' => '2026-12-04']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('movements.data', 2)
            ->where('movements.data.0.reason', 'Akhir periode')
            ->where('movements.data.1.reason', 'Awal periode')
            ->where('filters.from', '2026-12-04')
            ->where('filters.to', '2026-12-04')
        );
});

it('rejects invalid date filters for stock movement history', function (array $filters, string $field) {
    $index = route('admin.stock.movements');

    $this->actingAs(User::factory()->admin()->create())
        ->from($index)
        ->get(route('admin.stock.movements', $filters))
        ->assertRedirect($index)
        ->assertSessionHasErrors($field);
})->with([
    'invalid day' => [['from' => '2026-02-30'], 'from'],
    'invalid format' => [['to' => '12/04/2026'], 'to'],
    'reversed date range' => [['from' => '2026-12-05', 'to' => '2026-12-04'], 'to'],
]);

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
