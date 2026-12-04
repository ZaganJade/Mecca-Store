<?php

use App\Models\User;
use App\Modules\Order\Actions\OpenOrder;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\PaymentMethod;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

// Story 7.2 — Konfirmasi, Invoice, dan Riwayat Order (AC-7.2, AC-7.3, AC-7.4)

/**
 * @param  array<string, mixed>  $overrides
 */
function placeOrderFor(?User $customer, int $unitPrice = 250_000, array $overrides = []): Order
{
    return app(OpenOrder::class)->handle([
        'customer_id' => $customer?->id,
        'customer_name' => $customer?->name ?? 'Tamu',
        'customer_email' => $customer?->email ?? 'tamu@example.test',
        'payment_method' => PaymentMethod::Online,
        'subtotal' => $unitPrice * 2,
        'discount_total' => 10_000,
        'shipping_fee' => 18_000,
        'total' => $unitPrice * 2 - 10_000 + 18_000,
        'expires_at' => now()->addHour(),
        ...$overrides,
    ], [[
        'sku' => 'MCK-001-M',
        'product_name' => 'Linen Trench Coat',
        'variant_label' => 'Moss · M',
        'quantity' => 2,
        'unit_price' => $unitPrice,
        'discount_amount' => 10_000,
        'line_total' => $unitPrice * 2 - 10_000,
    ]]);
}

it('AC-7.2 shows the confirmation page with the order summary and invoice number', function () {
    $customer = User::factory()->create();
    $order = placeOrderFor($customer);

    expect($order->invoice_number)->toStartWith('INV-');

    $this->actingAs($customer)
        ->get(route('orders.confirmation', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/order/confirmation')
            ->where('order.order_number', $order->order_number)
            ->where('order.invoice_number', $order->invoice_number)
            ->where('order.total', 508_000)
            ->has('order.items', 1)
            ->where('invoice_url', route('orders.invoice', $order))
        );
});

it('AC-7.2 renders a printable invoice built from the order snapshot', function () {
    $customer = User::factory()->create();
    $order = placeOrderFor($customer);

    $this->actingAs($customer)
        ->get(route('orders.invoice', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/order/invoice')
            ->where('order.invoice_number', $order->invoice_number)
            ->where('order.items.0.unit_price', 250_000)
            ->where('order.items.0.line_total', 490_000)
            ->where('order.discount_total', 10_000)
            ->where('order.shipping_fee', 18_000)
        );
});

it('AC-7.2 lets a guest open confirmation and invoice only through a signed link', function () {
    $order = placeOrderFor(null);

    $this->get(route('orders.confirmation', $order))->assertNotFound();
    $this->get(route('orders.invoice', $order))->assertNotFound();

    $this->get(URL::signedRoute('orders.confirmation', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/order/confirmation')
            ->where('invoice_url', fn (string $url) => str_contains($url, 'signature='))
        );

    $this->get(URL::signedRoute('orders.invoice', $order))->assertOk();
});

it('AC-7.3 shows customers only their own orders', function () {
    $customer = User::factory()->create();
    $other = User::factory()->create();
    $mine = placeOrderFor($customer);
    $theirs = placeOrderFor($other);

    $this->actingAs($customer)
        ->get(route('orders.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/order/index')
            ->has('orders', 1)
            ->where('orders.0.order_number', $mine->order_number)
            ->where('pagination.total', 1)
        );

    $this->actingAs($customer)->get(route('orders.show', $mine))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/order/show')
            ->has('order.history', 1)
        );

    $this->actingAs($customer)->get(route('orders.show', $theirs))->assertNotFound();
    $this->actingAs($customer)->get(route('orders.invoice', $theirs))->assertNotFound();
});

it('AC-7.3 requires login for the customer order history', function () {
    $this->get(route('orders.index'))->assertRedirect(route('login'));
});

it('AC-1.6 prevents customers from accessing the administration dashboard and orders', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.dashboard'))
        ->assertForbidden();

    $this->get(route('admin.orders.index'))->assertForbidden();
    $this->get(route('admin.orders.show', Order::factory()->create()))->assertForbidden();
});

it('AC-7.3 lets admin see every order and filter by status and time', function () {
    $admin = User::factory()->admin()->create();
    $a = Order::factory()->status(OrderStatus::Confirmed)->create(['placed_at' => now()->subDays(10)]);
    $b = Order::factory()->status(OrderStatus::Confirmed)->create(['placed_at' => now()]);
    Order::factory()->status(OrderStatus::Cancelled)->create(['placed_at' => now()]);

    $this->actingAs($admin)
        ->get(route('admin.orders.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/order/index')
            ->has('orders', 3)
            ->has('statuses', 13)
        );

    $this->actingAs($admin)
        ->get(route('admin.orders.index', ['status' => 'confirmed']))
        ->assertInertia(fn (Assert $page) => $page->has('orders', 2)->where('filters.status', 'confirmed'));

    $today = now()->setTimezone('Asia/Jakarta')->format('Y-m-d');

    $this->actingAs($admin)
        ->get(route('admin.orders.index', ['status' => 'confirmed', 'from' => $today, 'to' => $today]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('orders', 1)
            ->where('orders.0.order_number', $b->order_number)
        );

    $this->actingAs($admin)
        ->get(route('admin.orders.index', ['q' => $a->order_number]))
        ->assertInertia(fn (Assert $page) => $page->has('orders', 1));

    $this->actingAs($admin)
        ->get(route('admin.orders.show', $a))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/order/show')->where('order.order_number', $a->order_number));
});

it('AC-7.3 rejects invalid admin filters', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.orders.index', ['status' => 'pre_order', 'from' => '2026-12-10', 'to' => '2026-12-01']))
        ->assertSessionHasErrors(['status', 'to']);
});

it('AC-7.4 keeps prices, discounts and shipping as snapshotted when later prices change', function () {
    $customer = User::factory()->create();
    $old = placeOrderFor($customer, 250_000);

    // Harga master naik; order berikutnya memakai harga baru.
    placeOrderFor($customer, 300_000, ['shipping_fee' => 25_000]);

    $this->actingAs($customer)
        ->get(route('orders.invoice', $old))
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.items.0.unit_price', 250_000)
            ->where('order.subtotal', 500_000)
            ->where('order.discount_total', 10_000)
            ->where('order.shipping_fee', 18_000)
            ->where('order.total', 508_000)
        );

    expect($old->items()->first()->unit_price)->toBe(250_000);
});
