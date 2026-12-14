<?php

use App\Models\User;
use App\Modules\Administration\Domain\ActivityLog;
use App\Modules\Identity\Domain\Enums\UserStatus;
use App\Modules\Identity\Domain\Models\AuthSession;
use Inertia\Testing\AssertableInertia as Assert;

// UC-017 langkah 2–3 — admin memperbarui status pelanggan dan melihat ringkasan retur/COD.

it('shows the account status and service summary on the customer page', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.customers.show', $customer))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/customer/customers/show')
            ->where('customer.status', 'active')
            ->where('customer.status_label', 'Aktif')
            ->where('service_summary.returns', ['total' => 0, 'open' => 0])
            ->where('service_summary.cod_failed', 0)
            ->has('service_summary.cod_window_days')
        );
});

it('deactivates a customer with a reason, revokes sessions, and logs the change', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    $rememberToken = $customer->remember_token;
    AuthSession::query()->create([
        'user_id' => $customer->id,
        'session_id' => 'sesi-pelanggan',
        'logged_in_at' => now(),
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.customers.status.update', $customer), ['status' => 'inactive'])
        ->assertSessionHasErrors('reason');

    $this->actingAs($admin)
        ->patch(route('admin.customers.status.update', $customer), ['status' => 'inactive', 'reason' => 'Penyalahgunaan voucher'])
        ->assertSessionHasNoErrors();

    expect($customer->refresh()->status)->toBe(UserStatus::Inactive)
        ->and($customer->remember_token)->not->toBe($rememberToken)
        ->and(AuthSession::query()->where('user_id', $customer->id)->whereNull('revoked_at')->exists())->toBeFalse();

    $log = ActivityLog::query()->sole();
    expect($log->action)->toBe('identity.customer_status_changed')
        ->and($log->before_state)->toBe(['status' => 'active'])
        ->and($log->after_state)->toBe(['status' => 'inactive'])
        ->and($log->reason)->toBe('Penyalahgunaan voucher');
});

it('reactivates a customer and clears the login lock', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create([
        'status' => UserStatus::Inactive,
        'failed_login_attempts' => 5,
        'locked_until' => now()->addMinutes(10),
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.customers.status.update', $customer), ['status' => 'active'])
        ->assertSessionHasNoErrors();

    $customer->refresh();
    expect($customer->status)->toBe(UserStatus::Active)
        ->and($customer->failed_login_attempts)->toBe(0)
        ->and($customer->locked_until)->toBeNull();
});

it('refuses to change staff accounts or reactivate anonymized accounts', function () {
    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();
    $anonymized = User::factory()->create([
        'status' => UserStatus::Inactive,
        'email' => 'deleted-9-abc@anonymized.invalid',
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.customers.status.update', $otherAdmin), ['status' => 'inactive', 'reason' => 'Coba'])
        ->assertSessionHasErrors('status');

    $this->actingAs($admin)
        ->patch(route('admin.customers.status.update', $anonymized), ['status' => 'active'])
        ->assertSessionHasErrors('status');

    expect($otherAdmin->refresh()->status)->toBe(UserStatus::Active)
        ->and($anonymized->refresh()->status)->toBe(UserStatus::Inactive);
});
