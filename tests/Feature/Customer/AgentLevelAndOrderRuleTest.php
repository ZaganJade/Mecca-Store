<?php

use App\Models\User;
use App\Modules\Administration\Domain\ActivityLog;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Customer\Contracts\AgentOrderRules;
use App\Modules\Customer\Domain\AgentLevel;
use App\Modules\Customer\Domain\AgentProfile;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Pricing\Contracts\AgentPriceQuote;
use Database\Seeders\AgentLevelSeeder;
use Database\Seeders\SettingsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

// Story 11.3 — Level Agen dan Checkout Agen (AC-11.4, AC-11.5)

beforeEach(function () {
    $this->seed([SettingsSeeder::class, AgentLevelSeeder::class]);
    $this->owner = User::factory()->owner()->create();
});

it('AC-11.4 seeds Silver and Gold levels from the PRD fixture', function () {
    expect(AgentLevel::query()->orderBy('discount_bps')->get()->map->toRule()->all())->toBe([
        ['code' => 'silver', 'label' => 'Silver', 'discount_bps' => 1500, 'min_order_qty' => 6, 'stock_visibility' => 'status'],
        ['code' => 'gold', 'label' => 'Gold', 'discount_bps' => 2500, 'min_order_qty' => 12, 'stock_visibility' => 'quantity'],
    ]);
});

it('AC-11.4 lets the owner manage level price lists and minimum order', function () {
    $silver = AgentLevel::query()->where('code', 'silver')->sole();

    $this->actingAs($this->owner)->get(route('admin.agent-levels.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/customer/agent-levels')->has('levels', 2));

    $this->actingAs($this->owner)->put(route('admin.agent-levels.update', $silver), [
        'label' => 'Silver', 'discount_bps' => 1800, 'min_order_qty' => 8, 'stock_visibility' => 'status',
    ])->assertRedirect(route('admin.agent-levels.index'));

    expect($silver->refresh())->discount_bps->toBe(1800)->min_order_qty->toBe(8);

    $log = ActivityLog::query()->where('action', 'agent.level_rules_changed')->sole();
    expect($log->before_state['discount_bps'])->toBe(1500)->and($log->after_state['discount_bps'])->toBe(1800);

    // Price list agen mengacu harga retail Catalog: 1.000.000 - 18% = 820.000.
    $variant = ProductVariant::factory()->create(['price_retail' => 1_000_000]);
    $agent = AgentProfile::factory()->active('silver', 8)->create();
    expect(app(AgentPriceQuote::class)->forViewer([$variant->id], $agent->user))->toBe([$variant->id => 820_000]);
});

it('AC-11.4 keeps level management owner-only', function () {
    $admin = User::factory()->admin()->create();
    $silver = AgentLevel::query()->where('code', 'silver')->sole();

    $this->actingAs($admin)->get(route('admin.agent-levels.index'))->assertForbidden();
    $this->actingAs($admin)->put(route('admin.agent-levels.update', $silver), [
        'label' => 'Silver', 'discount_bps' => 5000, 'min_order_qty' => 1, 'stock_visibility' => 'quantity',
    ])->assertForbidden();

    expect($silver->refresh()->discount_bps)->toBe(1500);
});

it('AC-11.5 validates the agent minimum order for checkout', function () {
    $agent = AgentProfile::factory()->active('gold', 12)->create();
    $rules = app(AgentOrderRules::class);

    $short = $rules->check($agent->user_id, [['sku_id' => 1, 'quantity' => 5], ['sku_id' => 2, 'quantity' => 6]]);
    expect($short->applies)->toBeTrue()
        ->and($short->passes())->toBeFalse()
        ->and($short->violations[0])->toBe('Minimum order agen level Gold adalah 12 pcs; keranjang berisi 11 pcs.');

    $ok = $rules->check($agent->user_id, [['sku_id' => 1, 'quantity' => 6], ['sku_id' => 2, 'quantity' => 6]]);
    expect($ok->passes())->toBeTrue()->and($ok->totalQty)->toBe(12);
});

it('AC-11.5 does not apply agent rules to customers or non-active agents', function () {
    $customer = User::factory()->create();
    $suspended = AgentProfile::factory()->active()->create(['status' => 'suspended']);
    $rules = app(AgentOrderRules::class);

    foreach ([$customer->id, $suspended->user_id, null] as $userId) {
        $check = $rules->check($userId, [['sku_id' => 1, 'quantity' => 1]]);
        expect($check->applies)->toBeFalse()->and($check->passes())->toBeTrue()->and($check->retailVouchersAllowed)->toBeTrue();
    }
});

it('AC-11.5 does not allow retail vouchers on agent-priced orders', function () {
    $agent = AgentProfile::factory()->active('silver', 6)->create();

    expect(app(AgentOrderRules::class)->check($agent->user_id, [['sku_id' => 1, 'quantity' => 6]])->retailVouchersAllowed)->toBeFalse();
});

it('AC-11.4 shows stock per level visibility on the product page', function () {
    $variant = ProductVariant::factory()->create(['price_retail' => 100_000]);
    StockBalance::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 2]);
    $slug = $variant->product->slug;

    $silver = AgentProfile::factory()->active('silver', 6)->create();
    $this->actingAs($silver->user)->get(route('products.show', $slug))
        ->assertInertia(fn (Assert $page) => $page
            ->where('variants.0.available', null)
            ->where('variants.0.stock_status', 'low')
            ->where('variants.0.agent_price', 85_000));

    $gold = AgentProfile::factory()->active('gold', 12)->create();
    $this->actingAs($gold->user)->get(route('products.show', $slug))
        ->assertInertia(fn (Assert $page) => $page->where('variants.0.available', 2)->where('variants.0.agent_price', 75_000));
});
