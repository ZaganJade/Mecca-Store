<?php

use App\Models\User;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Actions\RecordStockMovement;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Inventory\Domain\StockMovement;
use App\Modules\Inventory\Domain\StockMovementType;
use App\Modules\Inventory\Listeners\RestockInspectedReturn;
use App\Modules\Return\Actions\InspectReturnedItem;
use App\Modules\Return\Domain\Events\ReturnInspected;
use App\Modules\Return\Domain\InspectionResult;
use App\Modules\Return\Domain\ReturnInspection;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Support\Facades\DB;

// Story 12.3 — Inspeksi dan Restock (AC-12.4, BRULE-21, FR-036)

function stockOnHand(ProductVariant $variant): int
{
    return (int) StockBalance::query()->where('product_variant_id', $variant->id)->value('on_hand');
}

it('AC-12.4 restock hanya terjadi bila inspeksi menyatakan layak', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();
    app(RecordStockMovement::class)->handle($variant->id, StockMovementType::In, 10, reason: 'Stok awal');

    $event = app(InspectReturnedItem::class)->handle(
        inspector: $admin,
        returnId: 77,
        returnNumber: 'RET-2026-0077',
        productVariantId: $variant->id,
        quantity: 3,
        result: InspectionResult::Layak,
        notes: 'Barang masih bersegel',
    );

    app(RestockInspectedReturn::class)->handle($event);

    expect(stockOnHand($variant))->toBe(13)
        ->and(StockMovement::query()->where('type', StockMovementType::Return)->count())->toBe(1);
});

it('AC-12.4 barang tidak layak tidak menambah saldo sama sekali', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();
    app(RecordStockMovement::class)->handle($variant->id, StockMovementType::In, 10, reason: 'Stok awal');

    $event = app(InspectReturnedItem::class)->handle(
        inspector: $admin,
        returnId: 78,
        returnNumber: 'RET-2026-0078',
        productVariantId: $variant->id,
        quantity: 2,
        result: InspectionResult::TidakLayak,
        notes: 'Kain sobek',
    );

    app(RestockInspectedReturn::class)->handle($event);

    expect($event->allowsRestock())->toBeFalse()
        ->and(stockOnHand($variant))->toBe(10)
        ->and(StockMovement::query()->where('type', StockMovementType::Return)->count())->toBe(0);
});

it('AC-12.4 restock idempoten walau event dikirim ulang', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();

    $event = app(InspectReturnedItem::class)->handle(
        inspector: $admin,
        returnId: 79,
        returnNumber: 'RET-2026-0079',
        productVariantId: $variant->id,
        quantity: 4,
        result: InspectionResult::Layak,
    );

    app(RestockInspectedReturn::class)->handle($event);
    app(RestockInspectedReturn::class)->handle($event);

    expect(stockOnHand($variant))->toBe(4)
        ->and(StockMovement::query()->where('type', StockMovementType::Return)->count())->toBe(1);
});

it('AC-12.4 inspeksi tercatat dan masuk activity log', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();

    $event = app(InspectReturnedItem::class)->handle(
        inspector: $admin,
        returnId: 80,
        returnNumber: 'RET-2026-0080',
        productVariantId: $variant->id,
        quantity: 1,
        result: InspectionResult::Layak,
        notes: 'Layak dijual kembali',
    );

    $inspection = ReturnInspection::query()->findOrFail($event->inspectionId);

    expect($inspection->result)->toBe(InspectionResult::Layak)
        ->and($inspection->inspector_id)->toBe($admin->id)
        ->and($inspection->return_number)->toBe('RET-2026-0080');

    $log = DB::table('activity_logs')
        ->where('action', 'return.inspected')
        ->where('object_id', '80')
        ->first();

    expect($log)->not->toBeNull();
});

it('AC-12.4 menolak jumlah inspeksi nol atau negatif', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();

    expect(fn () => app(InspectReturnedItem::class)->handle(
        inspector: $admin,
        returnId: 81,
        returnNumber: 'RET-2026-0081',
        productVariantId: $variant->id,
        quantity: 0,
        result: InspectionResult::Layak,
    ))->toThrow(DomainException::class);

    expect(ReturnInspection::query()->count())->toBe(0);
});

it('AC-12.4 event ReturnInspected dikirim setelah transaksi commit', function () {
    $event = new ReturnInspected(
        eventId: 'evt-test',
        inspectionId: 1,
        returnId: 1,
        returnNumber: 'RET-2026-0001',
        productVariantId: 1,
        quantity: 1,
        result: InspectionResult::Layak,
        notes: null,
        inspectorId: 1,
        occurredAt: now()->toImmutable(),
    );

    expect($event)->toBeInstanceOf(ShouldDispatchAfterCommit::class);
});

it('memakai fakta inspeksi tersimpan saat payload event berubah', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();
    $otherVariant = ProductVariant::factory()->create();

    $event = app(InspectReturnedItem::class)->handle(
        inspector: $admin,
        returnId: 90,
        returnNumber: 'RET-2026-0090',
        productVariantId: $variant->id,
        quantity: 2,
        result: InspectionResult::Layak,
    );

    // Event replay with altered item and quantity must not mutate another SKU.
    $tampered = new ReturnInspected(
        eventId: 'replayed-90',
        inspectionId: $event->inspectionId,
        returnId: $event->returnId,
        returnNumber: $event->returnNumber,
        productVariantId: $otherVariant->id,
        quantity: 100,
        result: InspectionResult::Layak,
        notes: null,
        inspectorId: $admin->id,
        occurredAt: now()->toImmutable(),
    );

    app(RestockInspectedReturn::class)->handle($tampered);
    app(RestockInspectedReturn::class)->handle($event);

    expect(stockOnHand($variant))->toBe(2)
        ->and(stockOnHand($otherVariant))->toBe(0)
        ->and(StockMovement::query()->where('type', StockMovementType::Return)->count())->toBe(1);
});
