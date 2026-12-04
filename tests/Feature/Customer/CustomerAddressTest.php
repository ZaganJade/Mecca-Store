<?php

use App\Models\User;
use App\Modules\Customer\Domain\CustomerAddress;
use Inertia\Testing\AssertableInertia as Assert;

// Story 1.3 — Role Dasar, Profil, dan Alamat (AC-1.7)

/**
 * @return array<string, mixed>
 */
function addressPayload(array $overrides = []): array
{
    return [
        'label' => 'Rumah',
        'recipient_name' => 'Raffa Pratama',
        'phone' => '0812 3456 7890',
        'address_line' => 'Jalan Darmo Permai III No. 12',
        'district' => 'Dukuh Pakis',
        'city' => 'Surabaya',
        'province' => 'Jawa Timur',
        'postal_code' => '60189',
        'is_default' => false,
        ...$overrides,
    ];
}

it('AC-1.7 lets a customer view and update their profile including phone', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Nama Baru',
            'email' => $user->email,
            'phone' => '081234567890',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh())
        ->name->toBe('Nama Baru')
        ->phone->toBe('081234567890');

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => 'X', 'email' => $user->email, 'phone' => '12345'])
        ->assertSessionHasErrors('phone');
});

it('AC-1.7 shows the address book page', function () {
    $user = User::factory()->create();
    CustomerAddress::factory()->for($user)->create(['is_default' => true]);
    CustomerAddress::factory()->for($user)->create(['label' => 'Kantor']);
    CustomerAddress::factory()->create();

    $this->actingAs($user)
        ->get(route('addresses.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/customer/addresses')
            ->has('addresses', 2)
            ->where('addresses.0.is_default', true)
        );
});

it('AC-1.7 manages several addresses with a single default', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('addresses.store'), addressPayload())->assertRedirect(route('addresses.index'));
    $this->actingAs($user)->post(route('addresses.store'), addressPayload(['label' => 'Kantor', 'is_default' => true]));

    $addresses = $user->addresses()->orderBy('id')->get();

    expect($addresses)->toHaveCount(2)
        ->and($addresses[0]->phone)->toBe('081234567890')
        ->and($addresses[0]->is_default)->toBeFalse()
        ->and($addresses[1]->is_default)->toBeTrue();

    $this->actingAs($user)
        ->put(route('addresses.update', $addresses[0]), addressPayload(['city' => 'Sidoarjo', 'is_default' => true]))
        ->assertRedirect();

    expect($addresses[0]->refresh())->city->toBe('Sidoarjo')->is_default->toBeTrue()
        ->and($addresses[1]->refresh()->is_default)->toBeFalse();

    $this->actingAs($user)->delete(route('addresses.destroy', $addresses[0]))->assertRedirect();

    expect($user->addresses()->count())->toBe(1)
        ->and($addresses[1]->refresh()->is_default)->toBeTrue();
});

it('AC-1.7 makes the first address the default', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('addresses.store'), addressPayload());

    expect($user->addresses()->sole()->is_default)->toBeTrue();
});

it('AC-1.7 validates address input', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('addresses.store'), addressPayload(['phone' => '12', 'postal_code' => 'abc', 'city' => '']))
        ->assertSessionHasErrors(['phone', 'postal_code', 'city']);
});

it('AC-1.6 prevents a user from changing or deleting another user\'s address (IDOR)', function () {
    $owner = User::factory()->create();
    $attacker = User::factory()->create();
    $address = CustomerAddress::factory()->for($owner)->create(['city' => 'Surabaya']);

    $this->actingAs($attacker)
        ->put(route('addresses.update', $address), addressPayload(['city' => 'Jakarta']))
        ->assertForbidden();

    $this->actingAs($attacker)
        ->delete(route('addresses.destroy', $address))
        ->assertForbidden();

    expect($address->refresh()->city)->toBe('Surabaya');

    $this->actingAs($attacker)
        ->get(route('addresses.index'))
        ->assertInertia(fn (Assert $page) => $page->has('addresses', 0));
});
