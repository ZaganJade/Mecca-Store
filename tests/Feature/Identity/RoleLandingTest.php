<?php

use App\Models\User;
use App\Modules\Identity\Contracts\Permission;
use App\Modules\Identity\Domain\Enums\UserRole;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

// Story 1.1 AC-1.4 — pengguna diarahkan ke halaman sesuai perannya; `/admin` hanya untuk staf (AC-1.6).

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
    $this->withoutVite();
});

function revokeAdmin(Permission ...$permissions): void
{
    DB::table('role_permissions')
        ->where('role', UserRole::Admin->value)
        ->whereIn('permission', array_map(fn (Permission $p) => $p->value, $permissions))
        ->delete();
}

it('AC-1.4 sends guests on /dashboard and /admin to login', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
});

it('AC-1.4 sends /dashboard to the landing page of each role', function (UserRole $role, string $landing) {
    $user = User::factory()->role($role)->withTwoFactor()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect($landing);
})->with([
    'customer' => [UserRole::Customer, '/account'],
    'agent' => [UserRole::Agent, '/account'],
    'admin' => [UserRole::Admin, '/admin'],
    'owner' => [UserRole::Owner, '/admin'],
]);

it('AC-1.6 forbids customers and agents from /admin', function (UserRole $role) {
    $this->actingAs(User::factory()->role($role)->create())
        ->get(route('admin.dashboard'))
        ->assertForbidden();
})->with([
    'customer' => [UserRole::Customer],
    'agent' => [UserRole::Agent],
]);

it('AC-1.4 lands staff on the analytics dashboard from /admin', function (UserRole $role) {
    $this->actingAs(User::factory()->role($role)->withTwoFactor()->create())
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('admin.analytics'));

    $this->followingRedirects()
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/analytics/dashboard'));
})->with([
    'admin' => [UserRole::Admin],
    'owner' => [UserRole::Owner],
]);

it('AC-15.2 lands an admin without analytics on the first page they may open', function () {
    revokeAdmin(Permission::AnalyticsView);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('admin.orders.index'));
});

it('AC-15.2 lands an admin without any permission on their profile instead of a 403', function () {
    revokeAdmin(...Permission::cases());

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('profile.edit'));
});

it('AC-1.4 brings staff from login to the analytics dashboard', function () {
    $owner = User::factory()->owner()->create(['password' => 'password']);

    $this->post(route('login.store'), ['email' => $owner->email, 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'));

    $this->followingRedirects()
        ->post('/two-factor-challenge', ['recovery_code' => 'recovery-code-1'])
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/analytics/dashboard'));
});
