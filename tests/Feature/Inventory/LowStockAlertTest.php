<?php

use App\Models\User;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Inventory\Domain\Events\StockLow;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Inventory\Jobs\ScanLowStock;
use App\Modules\Notification\Infrastructure\TemplatedEmail;
use App\Modules\Notification\Listeners\SendStockLowAlert;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

// Story 9.3 — low stock alert (AC-9.5, FR-025).

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
    $this->withoutVite();
    $this->defaultThreshold = (int) app(Settings::class)->get('inventory.low_stock_threshold');
});

/** Saldo dengan stok tersedia tertentu dan ambang per SKU opsional. */
function lowStockBalance(int $available, ?int $threshold = null): StockBalance
{
    return StockBalance::factory()->create(['on_hand' => $available + 1, 'reserved' => 1, 'low_stock_threshold' => $threshold]);
}

it('AC-9.5 scan memakai ambang per SKU atau default Settings dan hanya mengirim alert sekali per hari', function () {
    Event::fake([StockLow::class]);
    $atDefault = lowStockBalance($this->defaultThreshold);
    $customHigh = lowStockBalance($this->defaultThreshold + 5, threshold: $this->defaultThreshold + 5);
    lowStockBalance($this->defaultThreshold + 1);
    lowStockBalance(1, threshold: 0);

    dispatch_sync(new ScanLowStock);
    dispatch_sync(new ScanLowStock);

    Event::assertDispatchedTimes(StockLow::class, 1);
    Event::assertDispatched(StockLow::class, function (StockLow $event) use ($atDefault, $customHigh): bool {
        return collect($event->items)->pluck('sku')->sort()->values()->all()
            === collect([$atDefault, $customHigh])->map(fn (StockBalance $b) => $b->variant->sku)->sort()->values()->all();
    });

    $this->travel(1)->day();
    dispatch_sync(new ScanLowStock);
    Event::assertDispatchedTimes(StockLow::class, 2);
});

it('AC-9.5 alert stok menipis dikirim ke staf satu kali per event', function () {
    Mail::fake();
    User::factory()->admin()->create();
    User::factory()->owner()->create();
    User::factory()->create();
    $event = new StockLow(
        eventId: '01JTESTSTOCKLOW0000000000A',
        items: [['sku' => 'SKU-LOW-1', 'product_name' => 'Gamis Uji', 'available' => 1, 'threshold' => 3]],
        occurredAt: now()->toImmutable(),
    );

    app(SendStockLowAlert::class)->handle($event);
    app(SendStockLowAlert::class)->handle($event);

    Mail::assertSent(TemplatedEmail::class, 2);
    Mail::assertSent(TemplatedEmail::class, fn (TemplatedEmail $mail): bool => $mail->template === 'inventory.low_stock');
});

it('AC-9.5 admin melihat daftar SKU menipis; pelanggan ditolak', function () {
    $low = lowStockBalance(0);
    lowStockBalance($this->defaultThreshold + 10);

    $this->actingAs(User::factory()->create())->get(route('admin.stock.low'))->assertForbidden();

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)
        ->get(route('admin.stock.low'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/inventory/low-stock')
            ->where('defaultThreshold', $this->defaultThreshold)
            ->where('filters.all', false)
            ->has('balances', 1)
            ->where('balances.0.sku', $low->variant->sku)
            ->where('balances.0.threshold', $this->defaultThreshold)
            ->where('balances.0.is_low', true));

    $this->actingAs($admin)
        ->get(route('admin.stock.low', ['all' => 1]))
        ->assertInertia(fn (Assert $page) => $page->has('balances', 2));
});

it('AC-9.5 admin mengatur ambang per SKU dengan audit; kosong kembali ke default', function () {
    $balance = lowStockBalance($this->defaultThreshold + 2);
    $admin = User::factory()->admin()->create();
    $url = route('admin.stock.low.threshold', $balance);

    $this->actingAs($admin)->patch($url, ['low_stock_threshold' => -1])->assertSessionHasErrors('low_stock_threshold');

    $this->actingAs($admin)->patch($url, ['low_stock_threshold' => $this->defaultThreshold + 2])->assertRedirect();
    expect($balance->refresh()->low_stock_threshold)->toBe($this->defaultThreshold + 2);
    $this->assertDatabaseHas('activity_logs', [
        'action' => 'inventory.low_stock_threshold_changed',
        'object_id' => (string) $balance->id,
        'actor_id' => $admin->id,
    ]);

    $this->actingAs($admin)->patch($url, ['low_stock_threshold' => null])->assertRedirect();
    expect($balance->refresh()->low_stock_threshold)->toBeNull();
});
