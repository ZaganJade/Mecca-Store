<?php

use App\Models\User;
use App\Modules\Identity\Actions\AuthenticateUserAction;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Identity\Domain\Enums\UserStatus;
use App\Modules\Identity\Domain\Models\AuthSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('registers a new customer with forced customer role, active status, session record, and audit log', function () {
    $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.45'])
        ->post(route('register.store'), [
            'name' => 'Pelanggan Baru',
            'email' => '  Pelanggan@Example.COM  ',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'owner',
            'status' => 'inactive',
        ]);

    $this->assertAuthenticated();
    $response->assertRedirect('/account');

    $user = User::query()->where('email', 'pelanggan@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->role)->toBe(UserRole::Customer)
        ->and($user->status)->toBe(UserStatus::Active);

    $this->assertDatabaseHas('auth_sessions', [
        'user_id' => $user->id,
        'ip_address_masked' => '203.0.113.xxx',
        'revoked_at' => null,
    ]);

    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $user->id,
        'actor_role' => UserRole::Customer->value,
        'action' => 'auth.registered',
        'object_type' => 'user',
        'object_id' => (string) $user->id,
    ]);
});

it('AC-1.2 returns the same generic error message for unknown email, wrong password, inactive account, and locked account', function () {
    $activeUser = User::factory()->create();
    $inactiveUser = User::factory()->create(['status' => UserStatus::Inactive]);
    $lockedUser = User::factory()->create(['status' => UserStatus::Locked]);

    $cases = [
        ['email' => 'tidak-ada@example.com', 'password' => 'password'],
        ['email' => $activeUser->email, 'password' => 'salah-password'],
        ['email' => $inactiveUser->email, 'password' => 'password'],
        ['email' => $lockedUser->email, 'password' => 'password'],
    ];

    foreach ($cases as $payload) {
        $response = $this->post(route('login.store'), $payload);

        $response->assertSessionHasErrors([
            'email' => AuthenticateUserAction::GENERIC_ERROR_MESSAGE,
        ]);
        $this->assertGuest();
    }
});

it('AC-1.3 blocks inactive and locked accounts and records login_blocked audit logs', function () {
    $inactiveUser = User::factory()->create(['status' => UserStatus::Inactive]);
    $lockedUser = User::factory()->create(['status' => UserStatus::Locked]);

    $this->post(route('login.store'), [
        'email' => $inactiveUser->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->post(route('login.store'), [
        'email' => $lockedUser->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();

    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $inactiveUser->id,
        'action' => 'auth.login_blocked',
        'reason' => 'account_inactive',
    ]);

    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $lockedUser->id,
        'action' => 'auth.login_blocked',
        'reason' => 'account_locked',
    ]);
});

it('AC-1.4 rotates session ID, masks IP in auth_sessions, and records auth.logged_in on login', function () {
    $user = User::factory()->create(['role' => UserRole::Customer]);

    $this->get(route('login'));
    $previousSessionId = session()->getId();

    $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.77'])
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect('/account');

    $newSessionId = session()->getId();

    expect($newSessionId)->not->toBe($previousSessionId);

    $authSession = AuthSession::query()
        ->where('user_id', $user->id)
        ->where('session_id', $newSessionId)
        ->first();

    expect($authSession)->not->toBeNull()
        ->and($authSession->ip_address_masked)->toBe('198.51.100.xxx')
        ->and($authSession->revoked_at)->toBeNull();

    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $user->id,
        'actor_role' => UserRole::Customer->value,
        'action' => 'auth.logged_in',
        'object_type' => 'auth_session',
        'object_id' => $authSession->id,
    ]);
});

it('AC-1.4 redirects each role to its designated landing route after login', function (UserRole $role, string $expectedPath) {
    $user = User::factory()->create(['role' => $role]);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect($expectedPath);
})->with([
    'customer' => [UserRole::Customer, '/account'],
    'agent' => [UserRole::Agent, '/account'],
    'admin' => [UserRole::Admin, '/admin'],
    'owner' => [UserRole::Owner, '/admin'],
]);

it('AC-1.8 enforces dynamic lockout settings from database and unlocks after lockout minutes elapse', function () {
    $now = now();

    DB::table('settings')->updateOrInsert(
        ['key' => 'security.lockout_attempts'],
        ['value' => json_encode(3), 'created_at' => $now, 'updated_at' => $now],
    );
    DB::table('settings')->updateOrInsert(
        ['key' => 'security.lockout_minutes'],
        ['value' => json_encode(10), 'created_at' => $now, 'updated_at' => $now],
    );

    $user = User::factory()->create();

    for ($i = 0; $i < 3; $i++) {
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors([
            'email' => AuthenticateUserAction::GENERIC_ERROR_MESSAGE,
        ]);
    }

    $user->refresh();

    expect($user->failed_login_attempts)->toBe(3)
        ->and($user->locked_until)->not->toBeNull();

    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $user->id,
        'action' => 'auth.account_locked',
        'reason' => 'max_login_attempts_exceeded',
    ]);

    // Selama masa lockout, password benar tetap ditolak
    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();

    // Setelah melewati durasi lockout (10 menit), akun bisa login lagi dan counter ter-reset
    $this->travel(11)->minutes();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect('/account');

    $this->assertAuthenticatedAs($user);

    $user->refresh();

    expect($user->failed_login_attempts)->toBe(0)
        ->and($user->locked_until)->toBeNull();
});

it('revokes active auth_session and records audit log on logout', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $activeSessionId = session()->getId();

    $this->withCookie(config('session.cookie'), $activeSessionId)
        ->post(route('logout'))
        ->assertRedirect(route('home'));

    $this->assertGuest();

    $session = AuthSession::query()
        ->where('user_id', $user->id)
        ->where('session_id', $activeSessionId)
        ->first();

    expect($session)->not->toBeNull()
        ->and($session->revoked_at)->not->toBeNull();

    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $user->id,
        'action' => 'auth.logged_out',
        'object_type' => 'user',
        'object_id' => (string) $user->id,
    ]);
});
