<?php

use App\Models\User;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

// Flow pelanggan: dashboard akun sebagai landing peran (AC-1.4) dan navigasi pembayaran/tracking.

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
    $this->withoutVite();
});

it('AC-1.4 shows the account dashboard with only the customer\'s own order overview', function () {
    $customer = User::factory()->create(['name' => 'Sari Rahma']);
    $other = User::factory()->create();

    Order::factory()->create(['customer_id' => $customer->id, 'placed_at' => now()->subDays(2)]);
    Order::factory()->status(OrderStatus::Shipped)->create(['customer_id' => $customer->id, 'placed_at' => now()->subDay()]);
    $latest = Order::factory()->status(OrderStatus::Completed)->create(['customer_id' => $customer->id]);
    Order::factory()->create(['customer_id' => $other->id]);

    $this->actingAs($customer)
        ->get(route('account.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/customer/dashboard')
            ->where('account.name', 'Sari Rahma')
            ->where('account.role_label', 'Pelanggan')
            ->where('account.agent_level', null)
            ->where('orders.active', 2)
            ->where('orders.awaiting_payment', 1)
            ->has('orders.recent', 3)
            ->where('orders.recent.0.order_number', $latest->order_number)
            ->where('orders.recent.0.status_label', 'Selesai'));
});

it('AC-1.4 keeps the account dashboard for shoppers only', function () {
    $this->get(route('account.dashboard'))->assertRedirect(route('login'));

    $admin = User::factory()->role(UserRole::Admin)->withTwoFactor()->create();
    $this->actingAs($admin)->get(route('account.dashboard'))->assertForbidden();
});

it('AC-1.4 returns the customer to the page requested before login', function () {
    $customer = User::factory()->create();

    $this->get(route('orders.index'))->assertRedirect(route('login'));

    $this->post(route('login.store'), [
        'email' => $customer->email,
        'password' => 'password',
    ])->assertRedirect(route('orders.index'));
});

it('labels the payment status and links the owner back to the order', function () {
    $customer = User::factory()->create();
    $order = Order::factory()->create(['customer_id' => $customer->id, 'total' => 150_000]);

    $this->actingAs($customer)->post(route('orders.payment.store', $order));

    $this->actingAs($customer)
        ->get(route('orders.payment.show', $order))
        ->assertInertia(fn (Assert $page) => $page
            ->component('payments/show')
            ->where('order.detail_url', route('orders.show', $order))
            ->where('payment.status', 'pending')
            ->where('payment.status_label', 'Menunggu pembayaran'));
});

it('links the tracking page back to the order for its owner', function () {
    $customer = User::factory()->create();
    $order = Order::factory()->status(OrderStatus::Processing)->create(['customer_id' => $customer->id]);

    $this->actingAs($customer)
        ->get(route('orders.tracking.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/shipping/tracking')
            ->where('detail_url', route('orders.show', $order)));
});
