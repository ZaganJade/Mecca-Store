<?php

use App\Models\User;
use App\Modules\Administration\Domain\ActivityLog;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Inventory\Domain\StockMovement;
use App\Modules\Inventory\Domain\StockMovementType;
use Inertia\Testing\AssertableInertia as Assert;

// FR-023, UC-011 langkah 2 — admin mencatat penerimaan barang (movement IN) dengan referensi, aktor, reason.

it('records a stock receipt as an IN movement with reference, actor and audit log', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create(['sku' => 'MCK-TERIMA-01']);
    StockBalance::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 4, 'reserved' => 1]);

    $this->actingAs($admin)
        ->post(route('admin.stock.receipts.store'), [
            'product_variant_id' => $variant->id,
            'quantity' => 12,
            'document_ref' => 'SJ-0042',
            'note' => 'Kiriman supplier',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $balance = StockBalance::query()->where('product_variant_id', $variant->id)->sole();
    $movement = StockMovement::query()->sole();

    expect($balance->on_hand)->toBe(16)
        ->and($movement->type)->toBe(StockMovementType::In)
        ->and($movement->quantity)->toBe(12)
        ->and($movement->actor_id)->toBe($admin->id)
        ->and($movement->reference_type)->toBe('stock_receipt')
        ->and($movement->reason)->toContain('SJ-0042');

    $log = ActivityLog::query()->sole();
    expect($log->action)->toBe('inventory.stock_received')
        ->and($log->actor_id)->toBe($admin->id)
        ->and($log->after_state['document_ref'])->toBe('SJ-0042');
});

it('creates the balance for a SKU that has never been stocked and lists it on the stock page', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create(['sku' => 'MCK-BARU-01']);

    $this->actingAs($admin)
        ->get(route('admin.stock.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/inventory/index')
            ->where('receiptOptions.0.id', $variant->id)
        );

    $this->actingAs($admin)
        ->post(route('admin.stock.receipts.store'), [
            'product_variant_id' => $variant->id,
            'quantity' => 5,
            'document_ref' => 'NOTA-7',
        ])
        ->assertSessionHasNoErrors();

    expect(StockBalance::query()->where('product_variant_id', $variant->id)->sole()->on_hand)->toBe(5);
});

it('rejects receipts without a document reference or with a non-positive quantity', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.stock.receipts.store'), [
            'product_variant_id' => $variant->id,
            'quantity' => 0,
            'document_ref' => '',
        ])
        ->assertSessionHasErrors(['quantity', 'document_ref']);

    expect(StockMovement::query()->count())->toBe(0);
});

it('denies customers from recording stock receipts', function () {
    $variant = ProductVariant::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.stock.receipts.store'), [
            'product_variant_id' => $variant->id,
            'quantity' => 3,
            'document_ref' => 'X-1',
        ])
        ->assertForbidden();
});
