<?php

use App\Models\User;
use App\Modules\Analytics\Contracts\KpiReadModel;
use App\Modules\Analytics\Domain\KpiPeriod;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Actions\RecordStockMovement;
use App\Modules\Inventory\Domain\StockMovementType;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderKind;
use App\Modules\Return\Actions\SubmitReturn;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnStatus;
use Database\Seeders\SettingsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\ReturnFixtures;

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
    $this->withoutVite();
    Storage::fake('private');
    config(['queue.default' => 'sync']);
    $this->admin = User::factory()->admin()->create();
    $this->customer = User::factory()->create();
    $this->variant = ProductVariant::factory()->create();
    app(RecordStockMovement::class)->handle($this->variant->id, StockMovementType::In, 10, reason: 'Stok awal');
    $this->order = ReturnFixtures::delivered($this->customer, 1, variant: $this->variant);
    $this->order->forceFill([
        'customer_phone' => '08123456789',
        'shipping_address' => [
            'recipient_name' => 'Fixture', 'phone' => '08123456789', 'address_line' => 'Jl. Uji 1',
            'district' => 'Kec', 'city' => 'Kota', 'province' => 'Jawa', 'postal_code' => '60243', 'area_code' => 'AREA-COD-1',
        ],
    ])->save();
    $this->case = app(SubmitReturn::class)->handle($this->customer, $this->order->order_number, ReturnFixtures::submission($this->order), [
        UploadedFile::fake()->image('fixture.jpg'),
    ]);
    ReturnFixtures::receive($this->case, $this->admin, $this->customer);
    $this->actingAs($this->admin)->post(route('admin.returns.inspect', $this->case), [
        'confirmed' => true, 'items' => [[
            'return_item_id' => $this->case->items()->sole()->id, 'result' => 'resellable', 'notes' => 'Layak',
        ]],
    ])->assertSessionHasNoErrors();
    expect($this->case->refresh()->status)->toBe(ReturnStatus::Inspected);
});

it('AC-12.6 creates its own zero-value replacement order and reserves stock without revenue', function () {
    $this->actingAs($this->admin)->post(route('admin.returns.replacement', $this->case), ['confirmed' => true])
        ->assertRedirect()->assertSessionHasNoErrors();

    $replacementOrder = Order::query()->where('kind', OrderKind::Replacement->value)->sole();
    $replacement = $this->case->refresh()->replacements()->sole();

    expect($replacementOrder->order_number)->not->toBe($this->order->order_number)
        ->and($replacementOrder->total)->toBe(0)->and($replacementOrder->subtotal)->toBe(0)
        ->and($replacementOrder->status->value)->toBe('confirmed')
        ->and($replacement->replacement_order_number)->toBe($replacementOrder->order_number)
        ->and($replacement->replacement_order_id)->toBe($replacementOrder->id)
        ->and($replacement->replacement_shipment_number)->toBeNull()
        ->and($replacement->movement_reference)->toBeNull();
    $this->assertDatabaseHas('stock_reservations', [
        'order_id' => $replacementOrder->id, 'product_variant_id' => $this->variant->id, 'quantity' => 1, 'status' => 'active',
    ]);
    $this->assertDatabaseHas('activity_logs', ['action' => 'return.replacement_prepared', 'object_id' => (string) $this->case->id]);
    expect(app(KpiReadModel::class)->summary(KpiPeriod::lastDays(7))->orderCount)->toBe(1);
    expect(Order::query()->count())->toBe(2);
});

it('AC-12.6 fulfils the replacement through real shipment and movement and completes the return', function () {
    $this->actingAs($this->admin)->post(route('admin.returns.replacement', $this->case), ['confirmed' => true])->assertSessionHasNoErrors();
    $replacementOrder = Order::query()->where('kind', OrderKind::Replacement->value)->sole();

    $this->post(route('admin.fulfillment.process', $replacementOrder))->assertSessionHasNoErrors();
    $this->post(route('admin.fulfillment.pack', $replacementOrder), ['courier' => 'MOCK-REG', 'service' => 'REG'])->assertSessionHasNoErrors();
    $this->post(route('admin.fulfillment.ship', $replacementOrder))->assertSessionHasNoErrors();

    $replacement = $this->case->refresh()->replacements()->sole();
    $shipmentAwb = DB::table('shipments')->where('order_id', $replacementOrder->id)->value('awb');

    expect($replacement->replacement_shipment_number)->toBe($shipmentAwb)
        ->and($replacement->movement_reference)->toBe('order:'.$replacementOrder->id)
        ->and($replacement->status->value)->toBe('shipped')
        ->and($this->case->refresh()->status)->toBe(ReturnStatus::Completed)
        ->and($this->case->resolution_reference)->toBe($replacementOrder->order_number);
    $this->assertDatabaseHas('stock_movements', [
        'product_variant_id' => $this->variant->id, 'type' => 'OUT', 'reference_type' => 'order', 'reference_id' => $replacementOrder->id,
    ]);
    $this->assertDatabaseHas('stock_balances', ['product_variant_id' => $this->variant->id, 'on_hand' => 10, 'reserved' => 0]);
    $this->assertDatabaseHas('return_status_histories', ['return_id' => $this->case->id, 'transition' => 'T-R10']);
});

it('AC-12.6 rejects preparing replacement before inspection or for a non-replacement resolution', function () {
    $fresh = ReturnCase::factory()->create([
        'order_id' => $this->order->id, 'customer_id' => $this->customer->id,
        'status' => ReturnStatus::Submitted, 'resolution' => null,
    ]);
    $this->actingAs($this->admin)->post(route('admin.returns.replacement', $fresh), ['confirmed' => true])
        ->assertSessionHasErrors('replacement');
    $this->actingAs($this->customer)->post(route('admin.returns.replacement', $this->case), ['confirmed' => true])
        ->assertForbidden();
    expect(Order::query()->where('kind', 'replacement')->count())->toBe(0);
});

it('AC-12.6 rejects duplicate preparation without creating another order', function () {
    $this->actingAs($this->admin)->post(route('admin.returns.replacement', $this->case), ['confirmed' => true])->assertSessionHasNoErrors();
    $this->post(route('admin.returns.replacement', $this->case), ['confirmed' => true])->assertSessionHasErrors('replacement');

    expect(Order::query()->where('kind', 'replacement')->count())->toBe(1)
        ->and($this->case->refresh()->replacements()->count())->toBe(1);
});

it('AC-12.6 rolls back the replacement order when stock cannot be reserved', function () {
    DB::table('stock_balances')->where('product_variant_id', $this->variant->id)->update(['on_hand' => 0, 'reserved' => 0]);

    $this->actingAs($this->admin)->post(route('admin.returns.replacement', $this->case), ['confirmed' => true])
        ->assertSessionHasErrors();

    expect(Order::query()->where('kind', 'replacement')->count())->toBe(0)
        ->and($this->case->refresh()->replacements()->count())->toBe(0)
        ->and($this->case->status)->toBe(ReturnStatus::Inspected);
});

it('AC-12.6 shows replacement references to customer and admin without leaking cost fields', function () {
    $this->actingAs($this->admin)->post(route('admin.returns.replacement', $this->case), ['confirmed' => true])->assertSessionHasNoErrors();
    $replacementOrder = Order::query()->where('kind', 'replacement')->sole();
    $this->post(route('admin.fulfillment.process', $replacementOrder))->assertSessionHasNoErrors();
    $this->post(route('admin.fulfillment.pack', $replacementOrder), ['courier' => 'MOCK-REG', 'service' => 'REG'])->assertSessionHasNoErrors();

    $this->actingAs($this->customer)->get(route('returns.show', $this->case))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('storefront/return/show')
            ->where('return_case.replacements.0.order_number', $replacementOrder->order_number)
            ->where('return_case.replacements.0.status', 'shipped')
            ->missing('return_case.replacements.0.unit_price')
            ->missing('return_case.replacements.0.hpp'));
});
