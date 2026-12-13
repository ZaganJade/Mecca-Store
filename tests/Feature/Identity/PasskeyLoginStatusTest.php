<?php

use App\Models\User;
use App\Modules\Identity\Domain\Enums\UserStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;

// SEC-01 / AC-1.3 untuk login passkey: Fortify memanggil Passkeys::allowsLogin()
// setelah verifikasi WebAuthn dan sebelum login(). Status akun harus diperiksa
// sama seperti login password.

function passkeyFor(User $user): Passkey
{
    DB::table('passkeys')->insert([
        'user_id' => $user->id, 'name' => 'Ponsel', 'credential_id' => 'cred-'.$user->id,
        'credential' => '{}', 'created_at' => now(), 'updated_at' => now(),
    ]);

    return Passkey::query()->where('user_id', $user->id)->sole();
}

function passkeyLoginRequest(): Request
{
    return Request::create('/passkeys/login', 'POST', server: ['REMOTE_ADDR' => '198.51.100.20']);
}

it('SEC-01 mengizinkan login passkey untuk akun aktif', function () {
    $user = User::factory()->create();

    expect(Passkeys::allowsLogin(passkeyLoginRequest(), passkeyFor($user)))->toBeTrue();
    $this->assertDatabaseMissing('activity_logs', ['actor_id' => $user->id, 'action' => 'auth.login_blocked']);
});

it('SEC-01 menolak login passkey untuk akun nonaktif dan terkunci serta mencatat audit', function () {
    $inactive = User::factory()->create(['status' => UserStatus::Inactive]);
    $locked = User::factory()->create(['status' => UserStatus::Locked]);

    expect(Passkeys::allowsLogin(passkeyLoginRequest(), passkeyFor($inactive)))->toBeFalse()
        ->and(Passkeys::allowsLogin(passkeyLoginRequest(), passkeyFor($locked)))->toBeFalse();

    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $inactive->id, 'action' => 'auth.login_blocked', 'reason' => 'account_inactive',
    ]);
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $locked->id, 'action' => 'auth.login_blocked', 'reason' => 'account_locked',
    ]);
});

it('SEC-01 menolak login passkey selama lockout percobaan password masih berlaku', function () {
    $user = User::factory()->create(['locked_until' => now()->addMinutes(10)]);

    expect(Passkeys::allowsLogin(passkeyLoginRequest(), passkeyFor($user)))->toBeFalse();
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $user->id, 'action' => 'auth.login_blocked', 'reason' => 'account_locked',
    ]);
});
