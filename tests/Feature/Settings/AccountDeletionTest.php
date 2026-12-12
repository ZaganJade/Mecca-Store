<?php

use App\Models\User;
use App\Modules\Checkout\Domain\Cart;
use App\Modules\Checkout\Domain\CheckoutAttempt;
use App\Modules\Customer\Domain\AgentProfile;
use App\Modules\Customer\Domain\CustomerAddress;
use App\Modules\Identity\Actions\DeleteOwnAccount;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Identity\Domain\Enums\UserStatus;
use App\Modules\Identity\Domain\Models\AuthSession;
use App\Modules\Order\Domain\Order;
use App\Modules\Return\Domain\ReturnCase;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

// FSD 5.5 SEC-03: aksi yang menghilangkan akses owner terakhir ditolak; staf
// tidak menghapus akunnya sendiri lewat pengaturan profil.
// SEC-09: pelanggan yang direferensikan transaksi dianonimkan, bukan dihapus.
// SEC-11: aksinya tercatat di audit log tanpa PII.

beforeEach(fn () => $this->withoutVite());

function deleteOwnAccountAs(User $user): TestResponse
{
    return test()->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password']);
}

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

it('SEC-09 anonymizes a customer with orders instead of deleting them', function () {
    $customer = User::factory()->withTwoFactor()->create(['name' => 'Siti Aminah', 'email' => 'siti@example.test', 'phone' => '081234567890']);
    $order = Order::factory()->create(['customer_id' => $customer->id]);
    $otherDevice = AuthSession::query()->create([
        'user_id' => $customer->id, 'session_id' => 'perangkat-lain', 'logged_in_at' => now(), 'last_active_at' => now(),
    ]);
    DB::table('sessions')->insert(['id' => 'perangkat-lain', 'user_id' => $customer->id, 'payload' => '', 'last_activity' => time()]);
    DB::table('passkeys')->insert([
        'user_id' => $customer->id, 'name' => 'Ponsel', 'credential_id' => 'cred-siti', 'credential' => '{}', 'created_at' => now(), 'updated_at' => now(),
    ]);

    deleteOwnAccountAs($customer)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('home'));

    $this->assertGuest();
    $account = User::query()->findOrFail($customer->id);
    expect($account->status)->toBe(UserStatus::Inactive)
        ->and($account->name)->not->toBe('Siti Aminah')
        ->and($account->email)->not->toContain('siti')
        ->and($account->phone)->toBeNull()
        ->and($account->two_factor_secret)->toBeNull()
        ->and($order->fresh()->customer_id)->toBe($customer->id)
        ->and($otherDevice->fresh()->revoked_at)->not->toBeNull();
    $this->assertDatabaseMissing('sessions', ['user_id' => $customer->id]);
    $this->assertDatabaseMissing('passkeys', ['user_id' => $customer->id]);

    $this->post(route('login.store'), ['email' => 'siti@example.test', 'password' => 'password']);
    $this->assertGuest();
});

it('SEC-09 erases saved addresses and masks the agent profile when anonymizing', function () {
    $agent = User::factory()->agent()->create();
    Order::factory()->create(['customer_id' => $agent->id]);
    $address = CustomerAddress::factory()->create(['user_id' => $agent->id]);
    $profile = AgentProfile::factory()->create([
        'user_id' => $agent->id, 'business_name' => 'Toko Berkah', 'phone' => '081211112222', 'city' => 'Malang', 'sales_channel' => 'Instagram @tokoberkah',
    ]);

    deleteOwnAccountAs($agent)->assertRedirect(route('home'));

    $this->assertModelMissing($address);
    expect($profile->fresh()->only(['business_name', 'phone', 'city', 'sales_channel']))
        ->not->toContain('Toko Berkah')
        ->not->toContain('081211112222')
        ->not->toContain('Malang')
        ->not->toContain('Instagram @tokoberkah');
});

it('SEC-09 anonymizes a customer with a return request instead of failing', function () {
    $customer = User::factory()->create();
    $order = Order::factory()->create(['customer_id' => $customer->id]);
    $return = ReturnCase::factory()->create(['order_id' => $order->id, 'customer_id' => $customer->id]);

    deleteOwnAccountAs($customer)->assertRedirect(route('home'));

    expect(User::query()->findOrFail($customer->id)->status)->toBe(UserStatus::Inactive)
        ->and($return->fresh()->customer_id)->toBe($customer->id);
});

it('SEC-09 still deletes a customer without transactions', function () {
    $customer = User::factory()->create();

    deleteOwnAccountAs($customer)->assertRedirect(route('home'));

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['id' => $customer->id]);
});

it('SEC-09 deletes a customer whose only trace is an abandoned checkout', function () {
    $customer = User::factory()->create();
    $cart = Cart::factory()->forUser($customer->id)->create();
    CheckoutAttempt::factory()->create(['cart_id' => $cart->id]);

    deleteOwnAccountAs($customer)->assertRedirect(route('home'));

    $this->assertDatabaseMissing('users', ['id' => $customer->id]);
    $this->assertModelMissing($cart);
});

it('SEC-11 audits anonymization and deletion without personal data', function () {
    $buyer = User::factory()->create(['name' => 'Siti Aminah', 'email' => 'siti@example.test', 'phone' => '081234567890']);
    Order::factory()->create(['customer_id' => $buyer->id]);
    $browser = User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@example.test', 'phone' => '081298765432']);

    deleteOwnAccountAs($buyer);
    deleteOwnAccountAs($browser);

    expect(DB::table('activity_logs')->where('action', 'identity.account_anonymized')->sole()->object_id)->toBe((string) $buyer->id)
        ->and(DB::table('activity_logs')->where('action', 'identity.account_deleted')->sole()->object_id)->toBe((string) $browser->id);

    $logs = DB::table('activity_logs')->get()->toJson();
    foreach (['Siti Aminah', 'siti@example.test', '081234567890', 'Budi Santoso', 'budi@example.test', '081298765432'] as $pii) {
        expect($logs)->not->toContain($pii);
    }
});
