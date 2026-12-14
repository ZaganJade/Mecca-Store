<?php

use App\Models\User;
use App\Modules\Customer\Domain\AgentProfile;
use App\Modules\Customer\Domain\AgentStatus;
use App\Modules\Customer\Domain\AgentStatusHistory;
use Database\Seeders\AgentLevelSeeder;
use Database\Seeders\SettingsSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CartCatalogFixtures;

// Penyelesaian flow agen terhadap FSD: harga & minimum order di cart (UC-004, BRULE-11/12),
// visibilitas stok per level (PRD §12A), riwayat status (DAT-09), dan aturan agen active (AC-11.4).

beforeEach(function () {
    $this->seed([SettingsSeeder::class, AgentLevelSeeder::class]);
    CartCatalogFixtures::seed();
});

it('AC-11.3 cart memakai harga agen, menampilkan minimum order, dan menahan voucher retail', function () {
    $agent = AgentProfile::factory()->active('silver', 6)->create()->user;

    $this->actingAs($agent)->post('/cart/items', ['product_variant_id' => 1, 'quantity' => 2])->assertRedirect();

    // 289.000 - 15% (half-up) = 245.650 per item (PRD §12A Silver).
    $this->actingAs($agent)->get('/cart')
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/cart/index')
            ->where('cart.lines.0.current_unit_price', 245_650)
            ->where('cart.lines.0.retail_unit_price', 289_000)
            ->where('cart.lines.0.agent_price', true)
            ->where('cart.lines.0.price_changed', false)
            ->where('cart.subtotal', 491_300)
            ->where('cart.lines.0.stock_available', null)
            ->where('cart.lines.0.stock_status', 'in_stock')
            ->where('cart.agent.level_label', 'Silver')
            ->where('cart.agent.min_order_qty', 6)
            ->where('cart.agent.total_qty', 2)
            ->where('cart.agent.violations.0', 'Minimum order agen level Silver adalah 6 pcs; keranjang berisi 2 pcs.')
            ->where('cart.promotion', null));
});

it('AC-11.3 pelanggan biasa dan agen non-active tetap melihat harga retail di cart', function (User $user) {
    $this->actingAs($user)->post('/cart/items', ['product_variant_id' => 1, 'quantity' => 1]);

    $this->actingAs($user)->get('/cart')
        ->assertInertia(fn (Assert $page) => $page
            ->where('cart.lines.0.current_unit_price', 289_000)
            ->where('cart.lines.0.agent_price', false)
            ->where('cart.lines.0.stock_available', 30)
            ->where('cart.agent', null));
})->with([
    'pelanggan' => fn () => User::factory()->create(),
    'agen suspended' => fn () => AgentProfile::factory()->active()->create(['status' => AgentStatus::Suspended])->user,
    'agen belum efektif' => fn () => AgentProfile::factory()->active()->create(['effective_from' => now()->addDay()])->user,
]);

it('PRD §12A agen Gold melihat jumlah stok dan lolos minimum order', function () {
    $agent = AgentProfile::factory()->active('gold', 12)->create()->user;

    $this->actingAs($agent)->post('/cart/items', ['product_variant_id' => 1, 'quantity' => 12]);

    $this->actingAs($agent)->get('/cart')
        ->assertInertia(fn (Assert $page) => $page
            ->where('cart.lines.0.stock_available', 30)
            ->where('cart.agent.level_label', 'Gold')
            ->where('cart.agent.violations', []));
});

it('DAT-09 mencatat riwayat status agen dan menampilkannya di detail admin', function () {
    $owner = User::factory()->owner()->create();
    $customer = User::factory()->create();

    $this->actingAs($customer)->post(route('agent-application.store'), [
        'business_name' => 'Toko Riwayat', 'phone' => '081234567890', 'city' => 'Bandung',
    ])->assertRedirect();
    $agent = AgentProfile::query()->where('user_id', $customer->id)->sole();

    $this->actingAs($owner)->post(route('admin.agents.decide', $agent), [
        'status' => 'active', 'level' => 'silver', 'min_order_qty' => 6, 'effective_from' => now('Asia/Jakarta')->format('Y-m-d'),
    ])->assertRedirect();
    $this->actingAs($owner)->post(route('admin.agents.decide', $agent), ['status' => 'suspended', 'reason' => 'Tunggakan'])
        ->assertRedirect();

    $histories = AgentStatusHistory::query()->where('agent_profile_id', $agent->id)->orderBy('id')->get();
    expect($histories)->toHaveCount(3)
        ->and($histories->map(fn ($h) => [$h->from_status?->value, $h->to_status->value, $h->actor_id])->all())->toBe([
            [null, 'pending', $customer->id],
            ['pending', 'active', $owner->id],
            ['active', 'suspended', $owner->id],
        ])
        ->and($histories[2]->reason)->toBe('Tunggakan');

    $this->actingAs($owner)->get(route('admin.agents.show', $agent))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/customer/agents/show')
            ->where('agent.level_label', 'Silver')
            ->has('agent.effective_from_display')
            ->has('agent.status_history', 3)
            ->where('agent.status_history.0.from_label', 'Aktif')
            ->where('agent.status_history.0.to_label', 'Ditangguhkan')
            ->where('agent.status_history.0.reason', 'Tunggakan')
            ->where('agent.status_history.0.actor_name', $owner->name)
            ->where('agent.allowed_next.0.value', 'active'));

    expect(fn () => $histories[0]->update(['reason' => 'ubah']))->toThrow(LogicException::class);
});

it('AC-11.4 owner mengubah level dan minimum order agen active tanpa mengubah status', function () {
    $owner = User::factory()->owner()->create();
    $agent = AgentProfile::factory()->active('silver', 6)->create();

    $this->actingAs($owner)->put(route('admin.agents.rules', $agent), [
        'level' => 'gold', 'min_order_qty' => 12, 'effective_from' => now('Asia/Jakarta')->format('Y-m-d'),
    ])->assertRedirect(route('admin.agents.show', $agent));

    expect($agent->refresh())->status->toBe(AgentStatus::Active)->level->toBe('gold')->min_order_qty->toBe(12);

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->put(route('admin.agents.rules', $agent), [
        'level' => 'silver', 'min_order_qty' => 1, 'effective_from' => now('Asia/Jakarta')->format('Y-m-d'),
    ])->assertForbidden();
    expect($agent->refresh()->level)->toBe('gold');
});
