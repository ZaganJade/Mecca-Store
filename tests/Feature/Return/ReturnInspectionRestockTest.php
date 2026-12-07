<?php

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Actions\RecordStockMovement;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Inventory\Domain\StockMovement;
use App\Modules\Inventory\Domain\StockMovementType;
use App\Modules\Return\Actions\InspectReturnedItem;
use App\Modules\Return\Actions\InspectReturnItems;
use App\Modules\Return\Actions\SubmitReturn;
use App\Modules\Return\Domain\Events\ReturnInspected;
use App\Modules\Return\Domain\InspectionResult;
use App\Modules\Return\Domain\ReturnInspection;
use App\Modules\Return\Domain\ReturnStatus;
use Database\Seeders\SettingsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ReturnFixtures;

// Story 12.3 — Inspeksi dan Restock (AC-12.4, BRULE-21, FR-036)

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
    $this->withoutVite();
    Storage::fake('private');
    config(['queue.default' => 'sync']);
});

function stockOnHand(ProductVariant $variant): int
{
    return (int) StockBalance::query()->where('product_variant_id', $variant->id)->value('on_hand');
}

it('AC-12.4 restock hanya terjadi bila inspeksi menyatakan layak', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();
    app(RecordStockMovement::class)->handle($variant->id, StockMovementType::In, 10, reason: 'Stok awal');
    $case = ReturnFixtures::received($admin, $variant, 3);

    $event = app(InspectReturnedItem::class)->handle(
        inspector: $admin,
        returnId: $case->id,
        returnNumber: $case->return_number,
        productVariantId: $variant->id,
        quantity: 3,
        result: InspectionResult::Layak,
        notes: 'Barang masih bersegel',
    );

    expect(stockOnHand($variant))->toBe(13)
        ->and(StockMovement::query()->where('type', StockMovementType::Return)->count())->toBe(1);
});

it('AC-12.4 barang tidak layak tidak menambah saldo sama sekali', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();
    app(RecordStockMovement::class)->handle($variant->id, StockMovementType::In, 10, reason: 'Stok awal');
    $case = ReturnFixtures::received($admin, $variant, 2);

    $event = app(InspectReturnedItem::class)->handle(
        inspector: $admin,
        returnId: $case->id,
        returnNumber: $case->return_number,
        productVariantId: $variant->id,
        quantity: 2,
        result: InspectionResult::TidakLayak,
        notes: 'Kain sobek',
    );

    expect($event->allowsRestock())->toBeFalse()
        ->and(stockOnHand($variant))->toBe(10)
        ->and(StockMovement::query()->where('type', StockMovementType::Return)->count())->toBe(0);
});

it('AC-12.4 restock idempoten walau event dikirim ulang', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();
    $case = ReturnFixtures::received($admin, $variant, 4);

    $event = app(InspectReturnedItem::class)->handle(
        inspector: $admin,
        returnId: $case->id,
        returnNumber: $case->return_number,
        productVariantId: $variant->id,
        quantity: 4,
        result: InspectionResult::Layak,
    );

    Event::dispatch($event);
    Event::dispatch($event);
    $retried = app(InspectReturnedItem::class)->handle($admin, $case->id, $case->return_number, $variant->id, 4, InspectionResult::Layak);

    expect(stockOnHand($variant))->toBe(4)
        ->and(StockMovement::query()->where('type', StockMovementType::Return)->count())->toBe(1)
        ->and($retried->eventId)->toBe($event->eventId)
        ->and($case->history()->where('transition', 'T-R09')->count())->toBe(1);
});

it('AC-12.4 inspeksi tercatat dan masuk activity log', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();
    $case = ReturnFixtures::received($admin, $variant);

    $event = app(InspectReturnedItem::class)->handle(
        inspector: $admin,
        returnId: $case->id,
        returnNumber: $case->return_number,
        productVariantId: $variant->id,
        quantity: 1,
        result: InspectionResult::Layak,
        notes: 'Layak dijual kembali',
    );

    $inspection = ReturnInspection::query()->findOrFail($event->inspectionId);

    expect($inspection->result)->toBe(InspectionResult::Layak)
        ->and($inspection->inspector_id)->toBe($admin->id)
        ->and($inspection->return_number)->toBe($case->return_number)
        ->and($case->refresh()->status)->toBe(ReturnStatus::Inspected)
        ->and($case->inspection_result)->toBe('resellable')
        ->and($inspection->return_item_id)->toBe($case->items()->sole()->id);

    $log = DB::table('activity_logs')
        ->where('action', 'return.inspected')
        ->where('object_id', (string) $case->id)
        ->first();

    expect($log)->not->toBeNull();
    $this->actingAs($admin)->get(route('admin.returns.show', $case))->assertInertia(fn (Assert $page) => $page
        ->component('admin/return/show')->where('return_case.items.0.inspection.result', 'resellable')
        ->where('return_case.items.0.inspection.restocked', true)->where('return_case.restock_pending', false));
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

it('AC-12.4 dispatch dan restock menunggu commit nyata dan tidak terbit saat rollback', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();
    $case = ReturnFixtures::received($admin, $variant);
    $events = [];
    Event::listen(ReturnInspected::class, function (ReturnInspected $event) use (&$events): void {
        $events[] = $event;
    });
    DB::beginTransaction();
    app(InspectReturnedItem::class)->handle($admin, $case->id, $case->return_number, $variant->id, 1, InspectionResult::Layak);
    expect($events)->toBe([])->and(stockOnHand($variant))->toBe(0);
    DB::rollBack();
    expect($events)->toBe([])->and($case->refresh()->status)->toBe(ReturnStatus::Received);
    DB::beginTransaction();
    app(InspectReturnedItem::class)->handle($admin, $case->id, $case->return_number, $variant->id, 1, InspectionResult::Layak);
    expect(stockOnHand($variant))->toBe(0);
    DB::commit();
    expect($events)->toHaveCount(1)->and(stockOnHand($variant))->toBe(1);
});

it('memakai fakta inspeksi tersimpan saat payload event berubah', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();
    $otherVariant = ProductVariant::factory()->create();
    $case = ReturnFixtures::received($admin, $variant, 2);

    config(['queue.default' => 'database']);
    $event = app(InspectReturnedItem::class)->handle(
        inspector: $admin,
        returnId: $case->id,
        returnNumber: $case->return_number,
        productVariantId: $variant->id,
        quantity: 2,
        result: InspectionResult::Layak,
    );

    expect(stockOnHand($variant))->toBe(0);
    // Dispatcher sesungguhnya, bukan pemanggilan listener manual.
    config(['queue.default' => 'sync']);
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

    Event::dispatch($tampered);
    Event::dispatch($event);

    expect(stockOnHand($variant))->toBe(2)
        ->and(stockOnHand($otherVariant))->toBe(0)
        ->and(StockMovement::query()->where('type', StockMovementType::Return)->count())->toBe(1);
});

it('AC-12.4 rejects wrong status ownership quantities and changing a persisted inspection', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();
    $case = ReturnFixtures::received($admin, $variant, 2);
    $inspect = app(InspectReturnedItem::class);
    expect(fn () => $inspect->handle(User::factory()->create(), $case->id, $case->return_number, $variant->id, 2, InspectionResult::Layak))
        ->toThrow(AuthorizationException::class);
    foreach ([[ProductVariant::factory()->create()->id, 2], [$variant->id, 3], [$variant->id, 1]] as [$skuId, $quantity]) {
        expect(fn () => $inspect->handle($admin, $case->id, $case->return_number, $skuId, $quantity, InspectionResult::Layak))
            ->toThrow(ValidationException::class);
    }
    $inspect->handle($admin, $case->id, $case->return_number, $variant->id, 2, InspectionResult::TidakLayak);
    expect(fn () => $inspect->handle($admin, $case->id, $case->return_number, $variant->id, 2, InspectionResult::Layak))
        ->toThrow(ValidationException::class);
    expect(stockOnHand($variant))->toBe(0)->and($case->inspections()->count())->toBe(1);
    expect(fn () => $case->inspections()->sole()->update(['result' => InspectionResult::Layak]))->toThrow(LogicException::class);
});

it('AC-12.4 HTTP inspection supports mixed items atomically and restocks only the resellable line', function () {
    $customer = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $order = ReturnFixtures::delivered($customer);
    $secondSku = ProductVariant::factory()->create();
    $second = $order->items()->create([
        'product_variant_id' => $secondSku->id, 'sku' => $secondSku->sku, 'product_name' => 'Fixture kedua',
        'quantity' => 1, 'unit_price' => 100_000, 'line_total' => 100_000,
    ]);
    $first = $order->items()->oldest('id')->firstOrFail();
    $case = app(SubmitReturn::class)->handle($customer, $order->order_number, [
        'items' => [['order_item_id' => $first->id, 'quantity' => 2], ['order_item_id' => $second->id, 'quantity' => 1]],
        'reason_code' => 'defective', 'reason' => 'Fixture', 'requested_resolution' => 'replacement',
    ], [UploadedFile::fake()->image('fixture.jpg')]);
    ReturnFixtures::receive($case, $admin, $customer);
    $lines = $case->items()->orderBy('id')->get();
    $data = ['confirmed' => true, 'items' => [
        ['return_item_id' => $lines[0]->id, 'result' => 'resellable', 'notes' => 'Masih bersegel'],
        ['return_item_id' => $lines[1]->id, 'result' => 'not_resellable', 'notes' => 'Kain sobek'],
    ]];
    $this->actingAs($admin)->get(route('admin.returns.show', $case))->assertInertia(fn (Assert $page) => $page
        ->component('admin/return/show')->where('return_case.actions.inspect', true));
    $this->post(route('admin.returns.inspect', $case), $data)->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('admin.returns.inspect', $case), $data)->assertRedirect()->assertSessionHasNoErrors();
    expect($case->refresh()->status)->toBe(ReturnStatus::Inspected)
        ->and($case->inspection_result)->toBe('not_resellable')
        ->and(StockBalance::query()->where('product_variant_id', $first->product_variant_id)->value('on_hand'))->toBe(2)
        ->and(stockOnHand($secondSku))->toBe(0)
        ->and(StockMovement::query()->where('type', StockMovementType::Return)->count())->toBe(1);
    $this->actingAs($customer)->get(route('returns.show', $case))->assertInertia(fn (Assert $page) => $page
        ->component('storefront/return/show')->where('return_case.items.1.inspection.restocked', false));
    $this->post(route('admin.returns.inspect', $case), $data)->assertForbidden();
});

it('AC-12.4 inspection rollback on audit failure leaves no event history or stock effect', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();
    $case = ReturnFixtures::received($admin, $variant);
    $audit = Mockery::mock(AuditLog::class);
    $audit->shouldReceive('record')->once()->andThrow(new RuntimeException('Fixture audit failure'));
    app()->instance(AuditLog::class, $audit);
    expect(fn () => app(InspectReturnItems::class)->handle($admin, $case->id, [[
        'return_item_id' => $case->items()->sole()->id, 'result' => 'resellable',
    ]]))->toThrow(RuntimeException::class);
    expect($case->refresh()->status)->toBe(ReturnStatus::Received)
        ->and($case->inspections()->count())->toBe(0)->and(stockOnHand($variant))->toBe(0);
    $this->assertDatabaseMissing('return_status_histories', ['return_id' => $case->id, 'transition' => 'T-R09']);
});

it('AC-12.4 rejects inspection before receipt and ignores client supplied quantity or stock decisions', function () {
    $customer = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $order = ReturnFixtures::delivered($customer);
    $case = app(SubmitReturn::class)->handle($customer, $order->order_number, ReturnFixtures::submission($order), [UploadedFile::fake()->image('fixture.jpg')]);
    $item = $case->items()->sole();
    $data = ['confirmed' => true, 'items' => [[
        'return_item_id' => $item->id, 'result' => 'not_resellable', 'quantity' => 999,
    ]], 'restock_decision' => 'restocked', 'inspection_result' => 'resellable'];
    $this->actingAs($admin)->post(route('admin.returns.inspect', $case), $data)->assertSessionHasErrors('inspection');
    expect($case->inspections()->count())->toBe(0);
    ReturnFixtures::receive($case, $admin, $customer);
    $unconfirmed = $data;
    unset($unconfirmed['confirmed']);
    $this->post(route('admin.returns.inspect', $case), $unconfirmed)->assertSessionHasErrors('confirmed');
    $this->post(route('admin.returns.inspect', $case), $data)->assertSessionHasNoErrors();
    expect($case->inspections()->sole()->quantity)->toBe(1)
        ->and($case->refresh()->inspection_result)->toBe('not_resellable')
        ->and($case->restock_decision)->toBe('not_restocked');
    $this->assertDatabaseCount('stock_movements', 0);
});

it('AC-12.4 ignores unlinked legacy inspections when completing item inspection', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();
    $case = ReturnFixtures::received($admin, $variant);
    ReturnInspection::query()->create([
        'return_id' => $case->id,
        'return_item_id' => null,
        'event_id' => null,
        'return_number' => $case->return_number,
        'product_variant_id' => $variant->id,
        'quantity' => 1,
        'result' => InspectionResult::Layak,
        'inspector_id' => $admin->id,
    ]);

    app(InspectReturnedItem::class)->handle(
        $admin, $case->id, $case->return_number, $variant->id, 1, InspectionResult::Layak,
    );

    expect($case->refresh()->status)->toBe(ReturnStatus::Inspected);
});
