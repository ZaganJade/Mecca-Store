<?php

use App\Models\User;
use App\Modules\Administration\Domain\ActivityLog;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Customer\Actions\DecideAgentStatus;
use App\Modules\Customer\Domain\AgentProfile;
use App\Modules\Customer\Domain\AgentStatus;
use App\Modules\Customer\Domain\Exceptions\AgentRuleViolation;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Inventory\Domain\StockBalance;
use Database\Seeders\AgentLevelSeeder;
use Database\Seeders\SettingsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

// Story 11.2 — Pengajuan dan Status Agen (AC-11.2, AC-11.3, AC-11.6)

beforeEach(fn () => $this->seed([SettingsSeeder::class, AgentLevelSeeder::class]));

/**
 * @return array<string, mixed>
 */
function activation(array $overrides = []): array
{
    return [
        'status' => 'active',
        'level' => 'silver',
        'min_order_qty' => 6,
        'effective_from' => now()->setTimezone('Asia/Jakarta')->format('Y-m-d'),
        ...$overrides,
    ];
}

it('AC-11.2 lets a customer apply and starts as pending', function () {
    $customer = User::factory()->create();

    $this->actingAs($customer)->post(route('agent-application.store'), [
        'business_name' => 'Toko Aisyah Collection', 'phone' => '0812-3456-7890', 'city' => 'Surabaya',
    ])->assertRedirect(route('agent-application.show'));

    expect(AgentProfile::query()->sole())
        ->status->toBe(AgentStatus::Pending)
        ->phone->toBe('081234567890');

    $this->actingAs($customer)->get(route('agent-application.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/customer/agent-application')
            ->where('application.status', 'pending'));

    $this->actingAs($customer)->post(route('agent-application.store'), [
        'business_name' => 'Lagi', 'phone' => '081234567890', 'city' => 'Surabaya',
    ])->assertSessionHasErrors('application');
});

it('AC-11.2 follows every agent transition in FSD 5.3.6', function () {
    $owner = User::factory()->owner()->create();
    $agent = AgentProfile::factory()->create();

    $this->actingAs($owner)->post(route('admin.agents.decide', $agent), activation())->assertRedirect();
    expect($agent->refresh())->status->toBe(AgentStatus::Active)->level->toBe('silver')->min_order_qty->toBe(6)
        ->and($agent->user->refresh()->role)->toBe(UserRole::Agent);

    $this->actingAs($owner)->post(route('admin.agents.decide', $agent), ['status' => 'suspended', 'reason' => 'Tunggakan'])->assertRedirect();
    expect($agent->refresh()->status)->toBe(AgentStatus::Suspended);

    $this->actingAs($owner)->post(route('admin.agents.decide', $agent), activation(['level' => 'gold', 'min_order_qty' => 12]))->assertRedirect();
    expect($agent->refresh())->status->toBe(AgentStatus::Active)->level->toBe('gold');

    $rejected = AgentProfile::factory()->create();
    $this->actingAs($owner)->post(route('admin.agents.decide', $rejected), ['status' => 'rejected', 'reason' => 'Data tidak lengkap']);
    expect($rejected->refresh()->status)->toBe(AgentStatus::Rejected);

    $this->actingAs($rejected->user)->post(route('agent-application.store'), [
        'business_name' => 'Ajukan ulang', 'phone' => '081234567890', 'city' => 'Malang',
    ])->assertRedirect();
    expect($rejected->refresh())->status->toBe(AgentStatus::Pending)->city->toBe('Malang');
});

it('AC-11.2 rejects transitions outside FSD 5.3.6 and incomplete activations', function () {
    $owner = User::factory()->owner()->create();
    $pending = AgentProfile::factory()->create();

    $this->actingAs($owner)->post(route('admin.agents.decide', $pending), ['status' => 'suspended', 'reason' => 'x'])
        ->assertSessionHasErrors(['decision' => 'Status agen tidak dapat diubah dari "Menunggu review" ke "Ditangguhkan".']);

    $this->actingAs($owner)->post(route('admin.agents.decide', $pending), ['status' => 'active'])
        ->assertSessionHasErrors(['level', 'min_order_qty', 'effective_from']);

    $this->actingAs($owner)->post(route('admin.agents.decide', $pending), activation(['level' => 'platinum']))
        ->assertSessionHasErrors(['decision' => 'Level agen "platinum" tidak dikenal.']);

    $this->actingAs($owner)->post(route('admin.agents.decide', $pending), ['status' => 'rejected'])
        ->assertSessionHasErrors('reason');

    expect($pending->refresh()->status)->toBe(AgentStatus::Pending);
});

it('AC-11.2 lets admin review agent data but not perform owner actions', function () {
    $admin = User::factory()->admin()->create();
    $agent = AgentProfile::factory()->create(['business_name' => 'Reseller Bandung']);

    $this->actingAs($admin)->get(route('admin.agents.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/customer/agents/index')->has('agents', 1));

    $this->actingAs($admin)->get(route('admin.agents.show', $agent))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/customer/agents/show')
            ->where('agent.business_name', 'Reseller Bandung')
            ->where('can_decide', false));

    $this->actingAs($admin)->post(route('admin.agents.decide', $agent), activation())->assertForbidden();
    $this->actingAs($admin)->put(route('admin.agents.rules', $agent), activation())->assertForbidden();

    expect($agent->refresh()->status)->toBe(AgentStatus::Pending);
});

it('AC-11.2 blocks owner-only decisions in the service layer too', function () {
    $admin = User::factory()->admin()->create();
    $agent = AgentProfile::factory()->create();

    expect(fn () => app(DecideAgentStatus::class)
        ->changeStatus($agent, AgentStatus::Rejected, $admin, 'x'))
        ->toThrow(AgentRuleViolation::class, 'Hanya owner');
});

it('AC-11.3 gives agent prices only to active agents with effective rules', function () {
    $variant = ProductVariant::factory()->create(['price_retail' => 1_480_000]);
    StockBalance::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10]);
    $slug = $variant->product->slug;

    $active = AgentProfile::factory()->active('silver')->create();
    $this->actingAs($active->user)->get(route('products.show', $slug))
        ->assertInertia(fn (Assert $page) => $page->where('variants.0.agent_price', 1_258_000));

    $gold = AgentProfile::factory()->active('gold', 12)->create();
    $this->actingAs($gold->user)->get(route('products.show', $slug))
        ->assertInertia(fn (Assert $page) => $page->where('variants.0.agent_price', 1_110_000));

    foreach ([AgentStatus::Pending, AgentStatus::Suspended, AgentStatus::Rejected] as $status) {
        $profile = AgentProfile::factory()->active()->create(['status' => $status]);
        $this->actingAs($profile->user)->get(route('products.show', $slug))
            ->assertInertia(fn (Assert $page) => $page->missing('variants.0.agent_price'));
    }

    $future = AgentProfile::factory()->active()->create(['effective_from' => now()->addDays(3)]);
    $this->actingAs($future->user)->get(route('products.show', $slug))
        ->assertInertia(fn (Assert $page) => $page->missing('variants.0.agent_price'));
});

it('AC-11.6 records agent status and level changes in the activity log', function () {
    $owner = User::factory()->owner()->create();
    $agent = AgentProfile::factory()->create();

    $this->actingAs($owner)->post(route('admin.agents.decide', $agent), activation());
    $this->actingAs($owner)->put(route('admin.agents.rules', $agent), [
        'level' => 'gold', 'min_order_qty' => 12, 'effective_from' => now()->format('Y-m-d'),
    ])->assertRedirect();

    $logs = ActivityLog::query()->where('object_type', 'agent')->orderBy('id')->get();

    expect($logs->pluck('action')->all())->toBe(['agent.status_changed', 'agent.level_changed'])
        ->and($logs[0]->before_state['status'])->toBe('pending')
        ->and($logs[0]->after_state['status'])->toBe('active')
        ->and($logs[1]->before_state['level'])->toBe('silver')
        ->and($logs[1]->after_state['level'])->toBe('gold')
        ->and($logs[1]->actor_role)->toBe('owner');
});
