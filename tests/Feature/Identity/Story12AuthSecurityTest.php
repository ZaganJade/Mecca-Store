<?php

use App\Models\User;
use App\Modules\Administration\Domain\ActivityLog;
use App\Modules\Identity\Actions\RequestPasswordResetAction;
use App\Modules\Identity\Actions\ResetPasswordWithTokenAction;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Identity\Domain\Models\AuthSession;
use App\Modules\Identity\Domain\Models\AuthToken;
use App\Modules\Notification\Contracts\EmailPort;
use App\Modules\Notification\Domain\EmailMessage;
use App\Modules\Notification\Infrastructure\TemplatedEmail;
use App\Support\ProviderException;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\InternalUsersSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
});

it('EmailPort sends templated email and rejects fail@ addresses deterministically', function () {
    Mail::fake();

    $port = app(EmailPort::class);

    $messageId = $port->send(new EmailMessage(
        to: 'pelanggan@meccastore.test',
        template: 'auth.password_reset',
        data: [
            'subject' => 'Reset Kata Sandi',
            'name' => 'Pelanggan',
            'resetUrl' => 'https://meccastore.test/reset-password/sample',
            'expiresInMinutes' => 30,
        ],
        idempotencyKey: 'reset-test-1',
    ));

    expect($messageId)->toStartWith('msg-');

    Mail::assertSent(TemplatedEmail::class, fn (TemplatedEmail $mail) => $mail->hasTo('pelanggan@meccastore.test')
        && $mail->template === 'auth.password_reset');

    expect(fn () => $port->send(new EmailMessage(
        to: 'fail@meccastore.test',
        template: 'auth.password_reset',
        data: ['subject' => 'Gagal'],
        idempotencyKey: 'reset-test-fail',
    )))->toThrow(ProviderException::class);
});

it('AC-1.1 renders forgot-password and reset-password Inertia pages', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/forgot-password'));

    $this->get(route('password.reset', ['token' => 'sample-token', 'email' => 'user@meccastore.test']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/reset-password')
            ->where('token', 'sample-token')
            ->where('email', 'user@meccastore.test'));
});

it('AC-1.1 hashes reset token, enforces single-use, revokes active sessions, and records audit logs', function () {
    Mail::fake();

    $user = User::factory()->create([
        'email' => 'sukma@meccastore.test',
        'password' => 'old-password',
    ]);

    $activeSession = AuthSession::query()->create([
        'user_id' => $user->id,
        'session_id' => 'active-session-id',
        'ip_address_masked' => '127.0.0.xxx',
        'user_agent' => 'PestTest',
        'logged_in_at' => now(),
        'last_active_at' => now(),
    ]);

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHas('status');

    $plainToken = null;
    Mail::assertSent(TemplatedEmail::class, function (TemplatedEmail $mail) use ($user, &$plainToken): bool {
        if (! $mail->hasTo($user->email) || $mail->template !== 'auth.password_reset') {
            return false;
        }

        $resetUrl = (string) ($mail->payload['resetUrl'] ?? '');
        $plainToken = basename((string) parse_url($resetUrl, PHP_URL_PATH));

        return $mail->payload['expiresInMinutes'] === 30 && $plainToken !== '';
    });

    $storedToken = AuthToken::query()->where('user_id', $user->id)->firstOrFail();

    expect($storedToken->token_hash)->toBe(hash('sha256', (string) $plainToken))
        ->and($storedToken->token_hash)->not->toBe($plainToken)
        ->and($storedToken->used_at)->toBeNull();

    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $user->id,
        'action' => 'auth.password_reset_requested',
        'object_type' => 'user',
        'object_id' => (string) $user->id,
    ]);

    // Reset pertama berhasil
    $this->post(route('password.update'), [
        'token' => $plainToken,
        'email' => $user->email,
        'password' => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

    $user->refresh();
    $storedToken->refresh();
    $activeSession->refresh();

    expect(Hash::check('new-secure-password', $user->password))->toBeTrue()
        ->and($storedToken->used_at)->not->toBeNull()
        ->and($activeSession->revoked_at)->not->toBeNull();

    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $user->id,
        'action' => 'auth.password_reset_completed',
        'object_type' => 'user',
        'object_id' => (string) $user->id,
    ]);

    // Token sekali pakai: percobaan kedua harus ditolak
    $this->post(route('password.update'), [
        'token' => $plainToken,
        'email' => $user->email,
        'password' => 'another-password-123',
        'password_confirmation' => 'another-password-123',
    ])->assertSessionHasErrors('email');
});

it('AC-1.1 rejects expired reset tokens based on Settings and requires re-requesting a new link', function () {
    Mail::fake();

    DB::table('settings')
        ->where('key', 'security.reset_token_minutes')
        ->update(['value' => json_encode(30)]);

    $user = User::factory()->create(['email' => 'expired@meccastore.test']);

    $this->post(route('password.email'), ['email' => $user->email]);

    $firstToken = null;
    Mail::assertSent(TemplatedEmail::class, function (TemplatedEmail $mail) use (&$firstToken): bool {
        $firstToken = basename((string) parse_url((string) $mail->payload['resetUrl'], PHP_URL_PATH));

        return true;
    });

    // Lewati masa berlaku 30 menit
    $this->travel(31)->minutes();

    $this->post(route('password.update'), [
        'token' => $firstToken,
        'email' => $user->email,
        'password' => 'new-password-after-expiry',
        'password_confirmation' => 'new-password-after-expiry',
    ])->assertSessionHasErrors('email');

    // Minta ulang tautan reset baru
    Mail::fake();
    $this->post(route('password.email'), ['email' => $user->email]);

    $secondToken = null;
    Mail::assertSent(TemplatedEmail::class, function (TemplatedEmail $mail) use (&$secondToken): bool {
        $secondToken = basename((string) parse_url((string) $mail->payload['resetUrl'], PHP_URL_PATH));

        return true;
    });

    $this->post(route('password.update'), [
        'token' => $secondToken,
        'email' => $user->email,
        'password' => 'new-password-after-rerequest',
        'password_confirmation' => 'new-password-after-rerequest',
    ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

    expect(Hash::check('new-password-after-rerequest', $user->refresh()->password))->toBeTrue();
});

it('enforces mandatory TOTP for roles listed in security.totp_roles and allows setup on settings/security', function (UserRole $role) {
    $staffWithoutTotp = User::factory()->role($role)->withoutTwoFactor()->create();

    $this->actingAs($staffWithoutTotp)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('security.edit'));

    $this->actingAs($staffWithoutTotp)
        ->getJson(route('admin.dashboard'))
        ->assertForbidden();

    // Halaman pengaturan keamanan tetap dapat diakses agar pengguna bisa mengaktifkan TOTP
    $this->actingAs($staffWithoutTotp)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/security')
            ->where('canManageTwoFactor', true)
            ->where('twoFactorEnabled', false));

    // Setelah TOTP aktif, akses admin diizinkan dan TOTP tidak boleh dinonaktifkan
    $staffWithTotp = User::factory()->role($role)->withTwoFactor()->create();

    $this->actingAs($staffWithTotp)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('admin.analytics'));

    $this->actingAs($staffWithTotp)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('two-factor.disable'))
        ->assertRedirect(route('security.edit'))
        ->assertSessionHasErrors('two_factor');
})->with([
    'owner' => [UserRole::Owner],
    'admin' => [UserRole::Admin],
]);

it('does not force TOTP for non-configured roles and respects dynamic security.totp_roles settings', function () {
    $customer = User::factory()->create();

    $this->actingAs($customer)
        ->get(route('dashboard'))
        ->assertRedirect('/account');

    // Ubah kebijakan Settings untuk mewajibkan TOTP bagi agen
    DB::table('settings')
        ->where('key', 'security.totp_roles')
        ->update(['value' => json_encode(['owner', 'admin', 'agent'])]);

    $agent = User::factory()->agent()->withoutTwoFactor()->create();

    $this->actingAs($agent)
        ->get(route('dashboard'))
        ->assertRedirect(route('security.edit'));
});

it('completes TOTP challenge login for staff and records auth session and audit log', function () {
    $owner = User::factory()->owner()->create([
        'email' => 'owner-totp@meccastore.test',
        'password' => 'password',
    ]);

    $this->post(route('login.store'), [
        'email' => $owner->email,
        'password' => 'password',
    ])->assertRedirect(route('two-factor.login'));

    $this->get(route('two-factor.login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/two-factor-challenge'));

    $this->post('/two-factor-challenge', [
        'recovery_code' => 'recovery-code-1',
    ])->assertRedirect('/admin');

    $this->assertAuthenticatedAs($owner);

    $this->assertDatabaseHas('auth_sessions', [
        'user_id' => $owner->id,
    ]);

    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $owner->id,
        'actor_role' => UserRole::Owner->value,
        'action' => 'auth.logged_in',
        'object_type' => 'auth_session',
    ]);
});

it('AC-1.5 prevents creating admin or owner via public registration', function () {
    $this->post(route('register.store'), [
        'name' => 'Fake Admin',
        'email' => 'fake-admin@meccastore.test',
        'role' => 'owner',
        'password' => 'secret-password-123',
        'password_confirmation' => 'secret-password-123',
    ])->assertRedirect(route('account.dashboard'));

    $user = User::query()->where('email', 'fake-admin@meccastore.test')->firstOrFail();

    expect($user->role)->toBe(UserRole::Customer);
});

it('AC-1.5 creates internal owner and admin accounts via Artisan CLI with audit log and rejects non-internal roles', function () {
    $this->artisan('identity:create-internal-user', [
        '--name' => 'Owner CLI',
        '--email' => 'owner-cli@meccastore.test',
        '--role' => 'owner',
        '--password' => 'SuperSecret123!',
        '--reason' => 'Onboarding owner baru',
    ])->assertSuccessful();

    $owner = User::query()->where('email', 'owner-cli@meccastore.test')->firstOrFail();

    expect($owner->role)->toBe(UserRole::Owner)
        ->and(Hash::check('SuperSecret123!', $owner->password))->toBeTrue();

    $this->assertDatabaseHas('activity_logs', [
        'actor_role' => 'cli',
        'action' => 'identity.internal_user_created',
        'object_type' => 'user',
        'object_id' => (string) $owner->id,
        'reason' => 'Onboarding owner baru',
    ]);

    // Role non-internal ditolak
    $this->artisan('identity:create-internal-user', [
        '--name' => 'Customer CLI',
        '--email' => 'customer-cli@meccastore.test',
        '--role' => 'customer',
        '--password' => 'SuperSecret123!',
    ])->assertFailed();

    // Email duplikat ditolak
    $this->artisan('identity:create-internal-user', [
        '--name' => 'Duplicate Owner',
        '--email' => 'owner-cli@meccastore.test',
        '--role' => 'admin',
        '--password' => 'SuperSecret123!',
    ])->assertFailed();
});

it('AC-1.5 seeds default owner and admin idempotently and protects activity_logs as append-only', function () {
    $this->seed(InternalUsersSeeder::class);
    $this->seed(InternalUsersSeeder::class);

    $owner = User::query()->where('email', config('identity.seed.owner.email'))->first();
    $admin = User::query()->where('email', config('identity.seed.admin.email'))->first();

    expect($owner)->not->toBeNull()
        ->and($owner->role)->toBe(UserRole::Owner)
        ->and($admin)->not->toBeNull()
        ->and($admin->role)->toBe(UserRole::Admin)
        ->and(User::query()->where('email', config('identity.seed.owner.email'))->count())->toBe(1);

    $log = ActivityLog::query()->firstOrFail();

    expect(fn () => $log->update(['reason' => 'diubah']))->toThrow(LogicException::class);
    expect(fn () => $log->delete())->toThrow(LogicException::class);
});

it('does not provision demo accounts outside local and testing environments', function () {
    $previous = app()->environment();
    app()->instance('env', 'production');

    try {
        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])->assertSuccessful();
    } finally {
        app()->instance('env', $previous);
    }

    $this->assertDatabaseMissing('users', ['email' => config('identity.seed.owner.email')]);
    $this->assertDatabaseMissing('users', ['email' => config('identity.seed.admin.email')]);
    $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
});

it('returns the same reset response for an unknown address and a delivery failure', function () {
    User::factory()->create(['email' => 'fail@meccastore.test']);

    foreach (['unknown@meccastore.test', 'fail@meccastore.test'] as $email) {
        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', 'Jika email terdaftar, tautan reset kata sandi telah dikirim.')
            ->assertSessionHasNoErrors();
    }
});

it('invalidates the previous reset token when a new token is requested', function () {
    Mail::fake();

    $user = User::factory()->create();
    $requestReset = app(RequestPasswordResetAction::class);
    $first = $requestReset->execute($user->email);
    $second = $requestReset->execute($user->email);

    expect($first)->not->toBeNull()
        ->and($second)->not->toBeNull()
        ->and($first)->not->toBe($second);

    expect(AuthToken::query()->where('user_id', $user->id)->whereNull('used_at')->count())->toBe(1);
    expect(fn () => app(ResetPasswordWithTokenAction::class)->execute($user->email, (string) $first, 'new-secure-password'))->toThrow(ValidationException::class);
});

it('deletes actual database sessions after reset without affecting other users', function () {
    Mail::fake();

    $user = User::factory()->create();
    $other = User::factory()->create();
    config(['session.driver' => 'database']);

    foreach (['old-session' => $user->id, 'other-session' => $other->id] as $id => $userId) {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $userId,
            'payload' => '',
            'last_activity' => time(),
        ]);
    }

    $token = app(RequestPasswordResetAction::class)->execute($user->email);
    expect($token)->not->toBeNull();

    app(ResetPasswordWithTokenAction::class)->execute($user->email, (string) $token, 'new-secure-password');

    $this->assertDatabaseMissing('sessions', ['id' => 'old-session']);
    $this->assertDatabaseHas('sessions', ['id' => 'other-session']);
});

it('rejects a previously authenticated session after a password reset', function () {
    Mail::fake();

    $user = User::factory()->create(['password' => 'old-password']);
    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'old-password',
    ]);
    $this->assertAuthenticatedAs($user);
    $session = AuthSession::query()->where('user_id', $user->id)->firstOrFail();
    $this->withCookie(config('session.cookie'), $session->session_id);
    $this->get(route('dashboard'))->assertRedirect('/account');

    $token = app(RequestPasswordResetAction::class)->execute($user->email);
    expect($token)->not->toBeNull();

    app(ResetPasswordWithTokenAction::class)->execute($user->email, (string) $token, 'new-secure-password');

    expect($session->refresh()->revoked_at)->not->toBeNull();

    // JSON requests do not send cookies in Laravel tests unless credentials are enabled.
    $this->withCredentials()->getJson(route('dashboard'))->assertUnauthorized();
    $this->assertGuest();
});

it('rejects weak internal CLI credentials in staging', function () {
    $previous = app()->environment();
    app()->instance('env', 'staging');

    try {
        $this->artisan('identity:create-internal-user', [
            '--name' => 'Staging Owner',
            '--email' => 'staging-owner@meccastore.test',
            '--role' => 'owner',
            '--password' => 'password',
        ])->assertFailed();
    } finally {
        app()->instance('env', $previous);
    }

    $this->assertDatabaseMissing('users', ['email' => 'staging-owner@meccastore.test']);
});
