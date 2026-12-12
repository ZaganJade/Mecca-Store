<?php

use App\Models\User;
use App\Modules\Identity\Actions\DeleteOwnAccount;
use App\Modules\Identity\Domain\Enums\UserRole;
use Illuminate\Auth\Access\AuthorizationException;
use Inertia\Testing\AssertableInertia as Assert;

// FSD 5.5 SEC-03: aksi yang menghilangkan akses owner terakhir ditolak; staf
// tidak menghapus akunnya sendiri lewat pengaturan profil.

beforeEach(fn () => $this->withoutVite());

it('SEC-03 rejects the last owner deleting their own account', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertForbidden();

    $this->assertAuthenticatedAs($owner);
    expect(User::query()->where('role', UserRole::Owner)->count())->toBe(1);
});

it('SEC-03 rejects an admin deleting their own account and hides the option', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.can.shop', false));

    $this->actingAs($admin)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertForbidden();

    expect($admin->fresh())->not->toBeNull();
});

it('SEC-03 refuses staff at the service layer as well', function () {
    $owner = User::factory()->owner()->create();

    expect(fn () => app(DeleteOwnAccount::class)->handle($owner))
        ->toThrow(AuthorizationException::class);

    expect($owner->fresh())->not->toBeNull();
});
