<?php

use App\Models\User;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnStatus;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CheckoutFixtures;

it('AC-12.1 connects actual HTTP checkout fulfillment delivery and return submission without invoking listeners manually', function () {
    $this->seed(SettingsSeeder::class);
    $this->withoutVite();
    Storage::fake('private');
    config(['queue.default' => 'sync']);
    // Jalankan afterCommit yang sesungguhnya pada database test in-memory,
    // bukan memanggil listener secara manual. Test berikutnya wajib migrate fresh.
    expect(config('database.connections.sqlite.database'))->toBe(':memory:');
    RefreshDatabaseState::$migrated = false;
    DB::commit();

    $customer = User::factory()->create();
    $variant = CheckoutFixtures::cart($this, $customer);
    $token = CheckoutFixtures::review($this, 'cod', app(Settings::class)->get('cod.areas')[0]);
    $this->post(route('checkout.orders'), ['confirmed' => true, 'idempotency_key' => $token])
        ->assertRedirect()->assertSessionHasNoErrors();
    $order = Order::query()->sole();
    $this->actingAs(User::factory()->admin()->create());
    $this->post(route('admin.fulfillment.process', $order))->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('admin.fulfillment.pack', $order), ['courier' => 'MOCK-REG', 'service' => 'REG'])->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('admin.fulfillment.ship', $order))->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('admin.fulfillment.deliver', $order), ['notes' => 'Fixture penerimaan'])->assertRedirect()->assertSessionHasNoErrors();
    expect($order->refresh()->status)->toBe(OrderStatus::Delivered);
    $this->assertDatabaseHas('stock_balances', ['product_variant_id' => $variant->id, 'on_hand' => 49, 'reserved' => 0]);

    $this->actingAs($customer)->get(route('returns.create', $order->order_number))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('storefront/return/create')->where('order.items.0.eligible_quantity', 1));
    $this->post(route('returns.store', $order->order_number), [
        'items' => [['order_item_id' => $order->items()->sole()->id, 'quantity' => 1]],
        'reason_code' => 'defective', 'reason' => 'Fixture rusak', 'requested_resolution' => 'replacement',
        'photos' => [UploadedFile::fake()->image('fixture.png')],
    ])->assertRedirect()->assertSessionHasNoErrors();
    $case = ReturnCase::query()->sole();
    $this->assertDatabaseHas('return_items', ['return_id' => $case->id, 'order_item_id' => $order->items()->sole()->id, 'quantity' => 1]);
    $this->get(route('returns.show', $case))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('storefront/return/show')->where('return_case.status', 'submitted'));
    $this->assertDatabaseHas('stock_balances', ['product_variant_id' => $variant->id, 'on_hand' => 49]);
    $this->actingAs(User::factory()->admin()->create());
    $this->post(route('admin.returns.decision', $case), [
        'confirmed' => true, 'action' => 'need_information', 'reason' => 'Jelaskan masalah jahitan',
        'deadline' => now()->addDay()->toIso8601String(),
    ])->assertRedirect()->assertSessionHasNoErrors();
    $this->actingAs($customer)->post(route('returns.reply', $case), ['reason' => 'Jahitan samping terlepas'])
        ->assertRedirect()->assertSessionHasNoErrors();
    $this->actingAs(User::factory()->admin()->create())->post(route('admin.returns.decision', $case), [
        'confirmed' => true, 'action' => 'approve', 'resolution' => 'replacement',
        'requires_physical_return' => true, 'deadline' => now()->addDay()->toIso8601String(),
    ])->assertRedirect()->assertSessionHasNoErrors();
    $this->actingAs($customer)->post(route('returns.ship-back', $case), ['confirmed' => true, 'awb' => 'RET-HTTP-FIXTURE'])
        ->assertRedirect()->assertSessionHasNoErrors();
    $this->actingAs(User::factory()->admin()->create())->post(route('admin.returns.receive', $case), ['confirmed' => true])
        ->assertRedirect()->assertSessionHasNoErrors();
    expect($case->refresh()->status)->toBe(ReturnStatus::Received);
    $this->assertDatabaseHas('stock_balances', ['product_variant_id' => $variant->id, 'on_hand' => 49]);
    $this->post(route('admin.returns.inspect', $case), ['confirmed' => true, 'items' => [[
        'return_item_id' => $case->items()->sole()->id, 'result' => 'resellable', 'notes' => 'Layak dijual kembali',
    ]]])->assertRedirect()->assertSessionHasNoErrors();
    expect($case->refresh()->status)->toBe(ReturnStatus::Inspected);
    $this->assertDatabaseHas('stock_balances', ['product_variant_id' => $variant->id, 'on_hand' => 50, 'reserved' => 0]);
    $this->assertDatabaseHas('stock_movements', [
        'product_variant_id' => $variant->id, 'type' => 'RETURN',
        'reference_type' => 'return_inspection', 'reference_id' => $case->inspections()->sole()->id, 'quantity' => 1,
    ]);
});
