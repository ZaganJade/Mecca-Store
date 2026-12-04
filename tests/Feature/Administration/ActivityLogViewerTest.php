<?php

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Domain\ActivityLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

// Story 15.3 — Viewer Activity Log (AC-15.3, FR-042, BRULE-26)

function logEntry(string $action, string $objectType, ?int $actorId = null, ?string $objectId = null, array $after = []): void
{
    app(AuditLog::class)->record(
        actorId: $actorId,
        actorRole: $actorId === null ? null : 'owner',
        action: $action,
        objectType: $objectType,
        objectId: $objectId,
        after: $after,
    );
}

it('AC-15.3 owner melihat activity log', function () {
    $owner = User::factory()->owner()->create();
    logEntry('product.created', 'product', $owner->id, '1', ['name' => 'Gamis Maroon']);

    $this->actingAs($owner)
        ->get(route('admin.activity-log.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/administration/activity-log')
            ->has('logs.data', 1)
            ->where('logs.data.0.action', 'product.created')
            ->where('logs.data.0.object_type', 'product')
            ->where('logs.data.0.actor_name', $owner->name)
        );
});

it('AC-15.3 admin biasa dan pelanggan tidak boleh membuka activity log', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.activity-log.index'))
        ->assertForbidden();

    $this->actingAs($customer)
        ->get(route('admin.activity-log.index'))
        ->assertForbidden();
});

it('tamu diarahkan ke login', function () {
    $this->get(route('admin.activity-log.index'))->assertRedirect();
});

it('AC-15.3 memfilter log berdasarkan objek', function () {
    $owner = User::factory()->owner()->create();
    logEntry('product.created', 'product', $owner->id, '1');
    logEntry('order.cancelled', 'order', $owner->id, '2');

    $this->actingAs($owner)
        ->get(route('admin.activity-log.index', ['object_type' => 'order']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.object_type', 'order')
        );
});

it('AC-15.3 memfilter log berdasarkan pengguna', function () {
    $owner = User::factory()->owner()->create();
    $admin = User::factory()->admin()->create();
    logEntry('product.created', 'product', $owner->id);
    logEntry('sku.created', 'sku', $admin->id);

    $this->actingAs($owner)
        ->get(route('admin.activity-log.index', ['user_id' => $admin->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.action', 'sku.created')
        );
});

it('AC-15.3 memfilter log berdasarkan rentang waktu Jakarta', function () {
    $owner = User::factory()->owner()->create();

    foreach ([
        '2026-12-03 16:59:59' => 'product.created',
        '2026-12-03 17:00:00' => 'product.updated',
        '2026-12-04 16:59:59' => 'sku.created',
        '2026-12-04 17:00:00' => 'sku.updated',
    ] as $time => $action) {
        $this->travelTo(Carbon::parse($time, 'UTC'), function () use ($action, $owner): void {
            logEntry($action, 'product', $owner->id);
        });
    }

    $this->actingAs($owner)
        ->get(route('admin.activity-log.index', ['from' => '2026-12-04', 'to' => '2026-12-04']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 2)
        );
});

it('AC-15.3 menolak rentang tanggal yang tidak valid', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->get(route('admin.activity-log.index', ['from' => '2026-12-05', 'to' => '2026-12-01']))
        ->assertSessionHasErrors('to');
});

it('AC-15.3 data sensitif tampil termasking', function () {
    $owner = User::factory()->owner()->create();

    logEntry('user.password_changed', 'user', $owner->id, (string) $owner->id, [
        'password' => 'rahasia-sekali',
        'two_factor_secret' => 'ABC123',
        'name' => 'Nama Terlihat',
    ]);

    $this->actingAs($owner)
        ->get(route('admin.activity-log.index'))
        ->assertInertia(function (Assert $page): void {
            $after = $page->toArray()['props']['logs']['data'][0]['after_state'];

            expect($after['password'])->toBe('[REDACTED]')
                ->and($after['two_factor_secret'])->toBe('[REDACTED]')
                ->and($after['name'])->toBe('Nama Terlihat');
        });
});

it('AC-15.3 activity log tidak bisa diubah atau dihapus', function () {
    $owner = User::factory()->owner()->create();
    logEntry('product.created', 'product', $owner->id);

    $log = ActivityLog::query()->firstOrFail();

    expect(fn () => $log->update(['action' => 'diubah']))->toThrow(LogicException::class);

    expect(fn () => $log->delete())->toThrow(LogicException::class);

    expect(DB::table('activity_logs')->count())->toBe(1);
});

it('memasking kredensial dalam alasan audit, termasuk data log lama', function () {
    $owner = User::factory()->owner()->create();

    app(AuditLog::class)->record(
        actorId: $owner->id,
        actorRole: 'owner',
        action: 'setting.changed',
        objectType: 'setting',
        reason: 'password=rahasia123 Bearer abc.def token:xyz',
    );

    $record = ActivityLog::query()->where('action', 'setting.changed')->firstOrFail();
    expect($record->reason)->not->toContain('rahasia123')
        ->not->toContain('abc.def')
        ->not->toContain('token:xyz');

    // Old rows may predate sanitization at insertion time.
    DB::table('activity_logs')
        ->where('id', $record->id)
        ->update(['reason' => 'api_key=legacy-secret']);

    $this->actingAs($owner)
        ->get(route('admin.activity-log.index', ['action' => 'setting.changed']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.reason', 'api_key=[REDACTED]')
        );
});
