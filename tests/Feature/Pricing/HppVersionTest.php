<?php

use App\Models\User;
use App\Modules\Administration\Domain\ActivityLog;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Order\Actions\OpenOrder;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Pricing\Contracts\HppLookup;
use App\Modules\Pricing\Domain\Events\HppVersionPublished;
use App\Modules\Pricing\Domain\HppVersion;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;

// Story 10.1 — Komponen dan Versi HPP (AC-10.1, AC-10.2, AC-10.9)

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
    $this->owner = User::factory()->owner()->create();
    $this->variant = ProductVariant::factory()->create(['sku' => 'LTC-MOSS-M', 'price_retail' => 1_480_000]);
});

/**
 * @return array<string, mixed>
 */
function hppPayload(array $components, ?string $effective = null): array
{
    return [
        'effective_from' => $effective ?? now()->setTimezone('Asia/Jakarta')->format('Y-m-d'),
        'notes' => 'Harga kain naik',
        'components' => array_map(fn ($amount, $component) => ['component' => $component, 'amount' => $amount], $components, array_keys($components)),
    ];
}

it('AC-10.1 lets the owner manage cost components per SKU', function () {
    $this->actingAs($this->owner)
        ->post(route('admin.hpp.versions.store', $this->variant), hppPayload([
            'bahan' => 600_000, 'aksesori' => 40_000, 'tenaga_kerja' => 200_000, 'packaging' => 14_000, 'overhead' => 40_000,
        ]))
        ->assertRedirect(route('admin.hpp.show', $this->variant));

    $version = HppVersion::query()->with('components')->sole();

    expect($version)
        ->version_no->toBe(1)
        ->total->toBe(894_000)
        ->is_complete->toBeTrue()
        ->and($version->components)->toHaveCount(5);

    $this->actingAs($this->owner)
        ->get(route('admin.hpp.show', $this->variant))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/pricing/hpp/show')
            ->has('versions', 1)
            ->where('versions.0.total', 894_000)
            ->where('current_version_id', $version->id)
            ->where('required_components', SettingsSeeder::values()['hpp.required_components'])
        );

    $this->actingAs($this->owner)
        ->get(route('admin.hpp.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/pricing/hpp/index')
            ->where('skus.0.hpp', 894_000)
            ->where('skus.0.is_complete', true)
        );
});

it('AC-10.1 marks a version incomplete when a required component from settings is missing', function () {
    $this->actingAs($this->owner)
        ->post(route('admin.hpp.versions.store', $this->variant), hppPayload(['bahan' => 600_000, 'tenaga_kerja' => 200_000]));

    expect(HppVersion::query()->sole()->is_complete)->toBeFalse();
});

it('AC-10.1 validates components', function () {
    $this->actingAs($this->owner)
        ->post(route('admin.hpp.versions.store', $this->variant), [
            'effective_from' => now()->subDays(3)->format('Y-m-d'),
            'components' => [
                ['component' => 'bahan', 'amount' => -1],
                ['component' => 'bahan', 'amount' => 100],
                ['component' => 'emas', 'amount' => 100],
            ],
        ])
        ->assertSessionHasErrors(['effective_from', 'components.0.amount', 'components.1.component', 'components.2.component']);
});

it('AC-10.1 keeps HPP management owner-only', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.hpp.index'))->assertForbidden();
    $this->actingAs($admin)
        ->post(route('admin.hpp.versions.store', $this->variant), hppPayload(['bahan' => 1]))
        ->assertForbidden();

    expect(HppVersion::query()->count())->toBe(0);
});

it('AC-10.2 applies versions by effective date and never edits old versions', function () {
    $lookup = app(HppLookup::class);
    $publish = fn (array $c, string $date) => $this->actingAs($this->owner)
        ->post(route('admin.hpp.versions.store', $this->variant), hppPayload($c, $date));

    $publish(['bahan' => 500_000, 'aksesori' => 1, 'tenaga_kerja' => 1, 'packaging' => 1], now()->format('Y-m-d'));
    $publish(['bahan' => 700_000, 'aksesori' => 1, 'tenaga_kerja' => 1, 'packaging' => 1], now()->addDays(10)->format('Y-m-d'));

    expect($lookup->effectiveAt([$this->variant->id], now())[$this->variant->id]['hpp'])->toBe(500_003)
        ->and($lookup->effectiveAt([$this->variant->id], now()->addDays(11))[$this->variant->id]['hpp'])->toBe(700_003)
        ->and(HppVersion::query()->orderBy('version_no')->pluck('version_no')->all())->toBe([1, 2]);

    $old = HppVersion::query()->where('version_no', 1)->sole();
    expect(fn () => $old->update(['total' => 1]))->toThrow(LogicException::class)
        ->and(fn () => $old->delete())->toThrow(LogicException::class);
});

it('AC-10.2 does not change the HPP snapshot of existing orders', function () {
    $this->actingAs($this->owner)->post(route('admin.hpp.versions.store', $this->variant),
        hppPayload(['bahan' => 80_000, 'aksesori' => 0, 'tenaga_kerja' => 0, 'packaging' => 0]));

    $snapshot = app(HppLookup::class)->effectiveAt([$this->variant->id], now())[$this->variant->id]['hpp'];

    $order = app(OpenOrder::class)->handle([
        'customer_name' => 'Uji', 'customer_email' => 'uji@example.test', 'payment_method' => PaymentMethod::Online,
        'subtotal' => 150_000, 'total' => 150_000,
    ], [[
        'product_variant_id' => $this->variant->id, 'sku' => $this->variant->sku, 'product_name' => 'Coat',
        'quantity' => 1, 'unit_price' => 150_000, 'line_total' => 150_000, 'unit_hpp' => $snapshot,
    ]]);

    $this->actingAs($this->owner)->post(route('admin.hpp.versions.store', $this->variant),
        hppPayload(['bahan' => 95_000, 'aksesori' => 0, 'tenaga_kerja' => 0, 'packaging' => 0]));

    expect($order->items()->sole()->unit_hpp)->toBe(80_000);
});

it('AC-10.9 records every HPP change in the activity log and publishes an event', function () {
    Event::fake([HppVersionPublished::class]);

    $this->actingAs($this->owner)->post(route('admin.hpp.versions.store', $this->variant),
        hppPayload(['bahan' => 600_000, 'aksesori' => 40_000, 'tenaga_kerja' => 200_000, 'packaging' => 14_000]));
    $this->actingAs($this->owner)->post(route('admin.hpp.versions.store', $this->variant),
        hppPayload(['bahan' => 650_000, 'aksesori' => 40_000, 'tenaga_kerja' => 200_000, 'packaging' => 14_000]));

    $logs = ActivityLog::query()->where('action', 'hpp.version_published')->orderBy('id')->get();

    expect($logs)->toHaveCount(2)
        ->and($logs[1]->actor_role)->toBe('owner')
        ->and($logs[1]->object_id)->toBe('LTC-MOSS-M')
        ->and($logs[1]->before_state)->toEqual(['version_no' => 1, 'total' => 854_000])
        ->and($logs[1]->after_state['total'])->toBe(904_000);

    Event::assertDispatchedTimes(HppVersionPublished::class, 2);
});
