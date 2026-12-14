<?php

use App\Models\User;
use App\Modules\Identity\Domain\Enums\UserStatus;
use App\Modules\Identity\Domain\Models\AuthSession;
use Illuminate\Support\Str;

// SEC-02 — sesi berakhir setelah absolute timeout walau terus aktif; idle timeout tetap SESSION_LIFETIME.

function pinnedSession(User $user, int $minutesAgo): string
{
    $id = Str::random(40);
    AuthSession::query()->create(['user_id' => $user->id, 'session_id' => $id, 'logged_in_at' => now()->subMinutes($minutesAgo)]);

    return $id;
}

it('keeps a session within the absolute lifetime', function () {
    config(['session.absolute_lifetime' => 60]);
    $user = User::factory()->create();
    $id = pinnedSession($user, 30);

    $this->actingAs($user)->withCookie(config('session.cookie'), $id)
        ->get('/account')
        ->assertOk();
});

it('logs out a session older than the absolute lifetime and revokes it', function () {
    config(['session.absolute_lifetime' => 60]);
    $user = User::factory()->create();
    $id = pinnedSession($user, 61);

    $this->actingAs($user)->withCookie(config('session.cookie'), $id)
        ->get('/account')
        ->assertRedirect(route('login'));

    $this->assertGuest();
    expect(AuthSession::query()->where('session_id', $id)->sole()->revoked_at)->not->toBeNull();
});

it('expires sessions without an auth session row, such as remember-me or passkey logins', function () {
    config(['session.absolute_lifetime' => 1]);
    $user = User::factory()->create();
    $id = Str::random(40);

    $this->actingAs($user)->withCookie(config('session.cookie'), $id)
        ->get('/account')
        ->assertOk();

    $this->travel(2)->minutes();

    $this->actingAs($user)->withCookie(config('session.cookie'), $id)
        ->get('/account')
        ->assertRedirect(route('login'));
    $this->assertGuest();
});

it('signs out an account that was deactivated while still signed in', function () {
    $user = User::factory()->create(['status' => UserStatus::Inactive]);

    $this->actingAs($user)
        ->get('/account')
        ->assertRedirect(route('login'));
    $this->assertGuest();
});
