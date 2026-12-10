<?php

use App\Models\User;
use App\Modules\Identity\Contracts\Permission;
use Database\Seeders\SettingsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

// Story 15.2 — permission granular (AC-15.2, FR-003, AC-14, FSD 2.4).

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
    $this->withoutVite();
});

/** @param  list<Permission>  $permissions */
function grantAdmin(User $owner, array $permissions): void
{
    test()->actingAs($owner)
        ->put(route('admin.permissions.update'), ['permissions' => array_map(fn (Permission $p) => $p->value, $permissions)])
        ->assertRedirect()
        ->assertSessionHasNoErrors();
}

it('AC-15.2 admin memegang semua fungsi operasional secara default', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.stock.index'))->assertOk();
    $this->actingAs($admin)->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('auth.can.permissions', array_map(fn (Permission $p) => $p->value, Permission::cases())));
});

it('AC-15.2 owner mencabut permission admin dan server menolak aksinya', function () {
    $owner = User::factory()->owner()->create();
    $admin = User::factory()->admin()->create();
    $everythingButOrders = array_values(array_filter(Permission::cases(), fn (Permission $p) => $p !== Permission::OrderManage));

    grantAdmin($owner, $everythingButOrders);

    $this->actingAs($admin)->get(route('admin.orders.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.returns.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.stock.index'))->assertOk();
    $this->actingAs($owner)->get(route('admin.orders.index'))->assertOk();
    $this->actingAs($owner)->get(route('admin.returns.index'))->assertOk();
    $this->assertDatabaseHas('activity_logs', [
        'action' => 'identity.permissions_changed',
        'object_type' => 'role',
        'object_id' => 'admin',
        'actor_id' => $owner->id,
    ]);

    grantAdmin($owner, Permission::cases());
    $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk();
});

it('AC-15.2 admin tidak otomatis mendapat hak role, secret, atau kebijakan owner', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.permissions.index'))->assertForbidden();
    $this->actingAs($admin)->put(route('admin.permissions.update'), ['permissions' => []])->assertForbidden();
    $this->actingAs($admin)->get(route('admin.settings.index'))->assertForbidden();
    $this->assertDatabaseMissing('activity_logs', ['action' => 'identity.permissions_changed']);
});

it('AC-15.2 owner tidak pernah terkunci walau semua permission admin dicabut (last-owner guard)', function () {
    $owner = User::factory()->owner()->create();

    grantAdmin($owner, []);

    $this->actingAs($owner)->get(route('admin.orders.index'))->assertOk();
    $this->actingAs($owner)->get(route('admin.permissions.index'))->assertOk();
});

it('AC-15.2 matriks permission tampil untuk owner dan menolak permission tak dikenal', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->get(route('admin.permissions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/identity/permissions')
            ->has('permissions', count(Permission::cases()))
            ->where('permissions.0.key', Permission::cases()[0]->value)
            ->where('permissions.0.granted', true));

    $this->actingAs($owner)
        ->put(route('admin.permissions.update'), ['permissions' => ['settings.manage']])
        ->assertSessionHasErrors('permissions.0');
});
