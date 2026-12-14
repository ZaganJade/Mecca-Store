<?php

use App\Models\User;
use App\Modules\Administration\Domain\ActivityLog;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use Inertia\Testing\AssertableInertia as Assert;

// T-O07/T-O08, AKS-06 — admin menahan dan melepas order dengan reason wajib dan activity log.

it('holds a packed order and releases it back to held_from', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->status(OrderStatus::Packed)->create();

    $this->actingAs($admin)
        ->get(route('admin.orders.show', $order))
        ->assertInertia(fn (Assert $page) => $page
            ->where('hold.can_hold', true)
            ->where('hold.can_release', false)
        );

    $this->actingAs($admin)
        ->post(route('admin.orders.hold', $order), ['reason' => ''])
        ->assertSessionHasErrors('reason');

    $this->actingAs($admin)
        ->post(route('admin.orders.hold', $order), ['reason' => 'Alamat perlu dikonfirmasi'])
        ->assertRedirect(route('admin.orders.show', $order));

    expect($order->refresh()->status)->toBe(OrderStatus::OnHold)
        ->and($order->held_from)->toBe(OrderStatus::Packed);

    $this->actingAs($admin)
        ->get(route('admin.orders.show', $order))
        ->assertInertia(fn (Assert $page) => $page->where('hold.can_release', true));

    $this->actingAs($admin)
        ->post(route('admin.orders.release', $order), ['reason' => 'Alamat sudah dikonfirmasi'])
        ->assertRedirect(route('admin.orders.show', $order));

    expect($order->refresh()->status)->toBe(OrderStatus::Packed)
        ->and($order->statusHistories()->pluck('transition')->map->value->all())->toContain('T-O07', 'T-O08');

    $actions = ActivityLog::query()->orderBy('id')->pluck('action')->all();
    expect($actions)->toBe(['order.held', 'order.released']);
});

it('rejects holding an order outside confirmed, processing or packed', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->status(OrderStatus::Shipped)->create();

    $this->actingAs($admin)
        ->post(route('admin.orders.hold', $order), ['reason' => 'Coba tahan'])
        ->assertSessionHasErrors('reason');

    expect($order->refresh()->status)->toBe(OrderStatus::Shipped)
        ->and(ActivityLog::query()->count())->toBe(0);
});
