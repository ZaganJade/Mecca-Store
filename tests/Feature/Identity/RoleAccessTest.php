<?php

use App\Models\User;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Identity\Infrastructure\IdentityGates;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

// Story 1.3 — Role Dasar, Profil, dan Alamat (AC-1.6)

beforeEach(function () {
    Route::middleware(['web', 'auth', 'can:'.IdentityGates::ACCESS_ADMIN])
        ->get('/_test/admin-area', fn () => 'admin area');
    Route::middleware(['web', 'auth', 'can:'.IdentityGates::OWNER_ONLY])
        ->get('/_test/owner-area', fn () => 'owner area');
});

it('AC-1.6 registers public sign-ups as customers only', function () {
    $this->post(route('register.store'), [
        'name' => 'Pelanggan Baru',
        'email' => 'baru@example.test',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'owner',
    ]);

    expect(User::query()->where('email', 'baru@example.test')->firstOrFail()->role)->toBe(UserRole::Customer);
});

it('AC-1.6 restricts admin screens to admin and owner on the server', function (UserRole $role, int $status) {
    $factory = User::factory()->role($role);

    if ($role->isStaff()) {
        $factory = $factory->withTwoFactor();
    }

    $this->actingAs($factory->create())
        ->get('/_test/admin-area')
        ->assertStatus($status);
})->with([
    'customer' => [UserRole::Customer, 403],
    'agent' => [UserRole::Agent, 403],
    'admin' => [UserRole::Admin, 200],
    'owner' => [UserRole::Owner, 200],
]);

it('AC-1.6 restricts owner-only actions to the owner', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/_test/owner-area')->assertForbidden();
    $this->actingAs(User::factory()->owner()->create())->get('/_test/owner-area')->assertOk();
});

it('AC-1.6 keeps staff out of customer-only screens', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('addresses.index'))
        ->assertForbidden();
});

it('AC-1.6 shares the abilities so menus follow the role', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(
            fn (Assert $page) => $page
                ->where('auth.can.access_admin', false)
                ->where('auth.can.shop', true)
                ->where('auth.user.role', 'customer')
        );

    $this->actingAs(User::factory()->owner()->create())
        ->get(route('dashboard'))
        ->assertInertia(
            fn (Assert $page) => $page
                ->where('auth.can.access_admin', true)
                ->where('auth.can.owner', true)
                ->where('auth.can.shop', false)
        );
});

it('AC-1.6 cannot raise a role through mass assignment', function () {
    $user = User::factory()->create();
    $user->fill(['role' => 'owner'])->save();

    expect($user->refresh()->role)->toBe(UserRole::Customer)
        ->and(Gate::forUser($user)->allows(IdentityGates::ACCESS_ADMIN))->toBeFalse();
});
