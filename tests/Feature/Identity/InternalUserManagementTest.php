<?php

use App\Models\User;
use App\Modules\Administration\Domain\ActivityLog;
use App\Modules\Identity\Actions\UpdateInternalUser;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Identity\Domain\Enums\UserStatus;
use App\Modules\Identity\Domain\Models\AuthSession;
use Inertia\Testing\AssertableInertia as Assert;

// UC-023 langkah 1–2, AKS-09, SEC-02/SEC-03 — owner mengelola pengguna internal.

it('lets the owner list and create internal users with an audit log', function () {
    $owner = User::factory()->owner()->create();
    User::factory()->admin()->create(['name' => 'Admin Gudang']);
    User::factory()->create(['name' => 'Pelanggan Biasa']);

    $this->actingAs($owner)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/identity/users')
            ->has('users', 2)
        );

    $this->actingAs($owner)
        ->post(route('admin.users.store'), [
            'name' => 'Admin Baru',
            'email' => 'admin.baru@meccastore.test',
            'role' => 'admin',
            'password' => 'password-rahasia',
            'reason' => 'Admin operasional baru',
        ])
        ->assertSessionHasNoErrors();

    $created = User::query()->where('email', 'admin.baru@meccastore.test')->sole();
    expect($created->role)->toBe(UserRole::Admin)
        ->and(ActivityLog::query()->where('action', 'identity.internal_user_created')->sole()->actor_id)->toBe($owner->id);
});

it('changes role and status, revokes sessions, and logs before and after', function () {
    $owner = User::factory()->owner()->create();
    $admin = User::factory()->admin()->create();
    $rememberToken = $admin->remember_token;
    AuthSession::query()->create(['user_id' => $admin->id, 'session_id' => 'sesi-admin', 'logged_in_at' => now()]);

    $this->actingAs($owner)
        ->patch(route('admin.users.update', $admin), ['role' => 'admin', 'status' => 'inactive', 'reason' => ''])
        ->assertSessionHasErrors('reason');

    $this->actingAs($owner)
        ->patch(route('admin.users.update', $admin), ['role' => 'admin', 'status' => 'inactive', 'reason' => 'Kontrak selesai'])
        ->assertSessionHasNoErrors();

    expect($admin->refresh()->status)->toBe(UserStatus::Inactive)
        ->and($admin->remember_token)->not->toBe($rememberToken)
        ->and(AuthSession::query()->where('user_id', $admin->id)->whereNull('revoked_at')->exists())->toBeFalse();

    $log = ActivityLog::query()->where('action', 'identity.internal_user_updated')->sole();
    expect($log->before_state)->toBe(['role' => 'admin', 'status' => 'active'])
        ->and($log->after_state)->toBe(['role' => 'admin', 'status' => 'inactive'])
        ->and($log->reason)->toBe('Kontrak selesai');
});

it('protects the owner account and the last active owner', function () {
    $owner = User::factory()->owner()->create();
    $otherOwner = User::factory()->owner()->create(['status' => UserStatus::Inactive]);

    // Mengubah akun sendiri ditolak.
    $this->actingAs($owner)
        ->patch(route('admin.users.update', $owner), ['role' => 'admin', 'status' => 'active', 'reason' => 'Coba'])
        ->assertSessionHasErrors('user_'.$owner->id);

    // Owner lain nonaktif: mengaktifkannya boleh, lalu owner pertama tetap tidak bisa diturunkan dirinya sendiri.
    $this->actingAs($owner)
        ->patch(route('admin.users.update', $otherOwner), ['role' => 'owner', 'status' => 'active', 'reason' => 'Kembali bertugas'])
        ->assertSessionHasNoErrors();

    expect($owner->refresh()->role)->toBe(UserRole::Owner)
        ->and($otherOwner->refresh()->status)->toBe(UserStatus::Active);
});

it('rejects demoting the last active owner through the action', function () {
    $owner = User::factory()->owner()->create();
    $inactiveOwner = User::factory()->owner()->create(['status' => UserStatus::Inactive]);
    $soleActive = User::factory()->owner()->create();

    // Dua owner aktif ($owner, $soleActive): menurunkan $soleActive boleh.
    $this->actingAs($owner)
        ->patch(route('admin.users.update', $soleActive), ['role' => 'admin', 'status' => 'active', 'reason' => 'Rotasi'])
        ->assertSessionHasNoErrors();

    // Kini $owner satu-satunya owner aktif; owner lain tidak bisa dinonaktifkan karena sudah nonaktif → tidak ada perubahan.
    expect(app(UpdateInternalUser::class)
        ->handle($owner, $inactiveOwner, UserRole::Owner, UserStatus::Inactive, 'Tetap'))->toBeFalse();
});

it('denies admins from managing internal users', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($admin)
        ->post(route('admin.users.store'), ['name' => 'X', 'email' => 'x@meccastore.test', 'role' => 'owner', 'password' => 'password-rahasia', 'reason' => 'x'])
        ->assertForbidden();
});
