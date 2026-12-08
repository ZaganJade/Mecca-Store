<?php

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Administration\Domain\ActivityLog;
use App\Modules\Administration\Domain\SettingDefinition;
use App\Modules\Administration\Domain\SettingsSchema;
use Database\Seeders\SettingsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

// Story 15.1 — Halaman Settings Owner (AC-15.1, AC-15.7, AC-15.8)

beforeEach(function () {
    $this->withoutVite();
    $this->seed(SettingsSeeder::class);
});

/**
 * Payload lengkap seperti halaman Settings: daftar dipecah per baris,
 * struktur JSON dikirim sebagai string.
 *
 * @param  array<string, mixed>  $overrides
 * @return array{values: array<string, mixed>}
 */
function settingsPayload(array $overrides = []): array
{
    $values = [];

    foreach (SettingsSchema::definitions() as $definition) {
        $value = array_key_exists($definition->key, $overrides)
            ? $overrides[$definition->key]
            : SettingsSeeder::values()[$definition->key];

        $values[$definition->key] = match ($definition->type) {
            SettingDefinition::TYPE_LIST => is_array($value) ? implode("\n", $value) : $value,
            SettingDefinition::TYPE_JSON => is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_SLASHES),
            default => $value,
        };
    }

    return ['values' => $values];
}

it('AC-15.1 mencakup seluruh key PRD §12A yang di-seed', function () {
    $seeded = array_keys(SettingsSeeder::values());
    $delegated = ['agent.levels'];

    expect(SettingsSchema::keys())->toBe(array_values(array_diff($seeded, $delegated)))
        ->and(SettingsSchema::keys())->not->toContain('agent.levels');
});

it('AC-15.1 menampilkan halaman Settings dengan nilai seed hanya untuk owner', function () {
    $this->actingAs(User::factory()->owner()->create())
        ->get(route('admin.settings.index'))
        ->assertOk()
        ->assertInertia(function (Assert $page) {
            $page->component('admin/settings/index')->has('groups', count(SettingsSchema::GROUPS));

            $groups = collect($page->toArray()['props']['groups']);
            $fields = $groups->flatMap(fn (array $group): array => $group['fields']);

            expect($fields->pluck('key')->all())->toBe(SettingsSchema::keys());

            $maxOrder = $fields->firstWhere('key', 'cod.max_order_value');
            expect($maxOrder['label'])->toBe('Nilai order maksimum COD')
                ->and($maxOrder['type'])->toBe('money')
                ->and($maxOrder['value'])->toBe(1_500_000);

            expect($fields->firstWhere('key', 'promo.max_vouchers')['keys'])
                ->toBe([
                    ['key' => 'item', 'label' => 'Voucher diskon item'],
                    ['key' => 'free_shipping', 'label' => 'Voucher subsidi ongkir'],
                ]);
        });

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.settings.index'))
        ->assertForbidden();
    $this->actingAs(User::factory()->create())
        ->get(route('admin.settings.index'))
        ->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.settings.update'), settingsPayload())
        ->assertForbidden();
});

it('AC-15.1 menyimpan perubahan setting secara atomic sehingga terbaca modul lain', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->patch(route('admin.settings.update'), settingsPayload([
            'cod.max_order_value' => 1_750_000,
            'cod.areas' => "  AREA-COD-1 \n\n AREA-COD-3 ",
            'promo.max_vouchers' => ['item' => '2', 'free_shipping' => '1'],
            'shipping.mock_rates' => '{"same_area_per_kg": 12000, "other_area_per_kg": 20000}',
        ]))
        ->assertRedirect(route('admin.settings.index'))
        ->assertSessionHas('status', '4 pengaturan diperbarui dan dicatat di activity log.');

    expect(app(Settings::class)->get('cod.max_order_value'))->toBe(1_750_000)
        ->and(app(Settings::class)->get('cod.areas'))->toBe(['AREA-COD-1', 'AREA-COD-3'])
        ->and(app(Settings::class)->get('promo.max_vouchers'))->toBe(['item' => 2, 'free_shipping' => 1])
        ->and(app(Settings::class)->get('shipping.mock_rates'))->toBe([
            'same_area_per_kg' => 12_000,
            'other_area_per_kg' => 20_000,
        ]);
});

it('AC-15.7 mencatat hanya setting yang berubah beserta nilai sebelum dan sesudah', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->patch(route('admin.settings.update'), settingsPayload([
            'refund.approval_threshold' => 750_000,
            'promo.max_vouchers' => ['item' => 2, 'free_shipping' => 1],
        ]))
        ->assertRedirect(route('admin.settings.index'));

    $logs = ActivityLog::query()->where('action', 'setting.updated')->get();

    expect($logs)->toHaveCount(2);

    $voucher = $logs->firstWhere('object_id', 'promo.max_vouchers');
    expect($voucher)->not->toBeNull()
        ->and($voucher->object_type)->toBe('setting')
        ->and($voucher->actor_id)->toBe($owner->id)
        ->and($voucher->actor_role)->toBe('owner')
        ->and($voucher->before_state)->toBe(['value' => ['item' => 1, 'free_shipping' => 1]])
        ->and($voucher->after_state)->toBe(['value' => ['item' => 2, 'free_shipping' => 1]])
        ->and($voucher->ip_address_masked)->toBe('127.0.0.xxx');

    $this->actingAs($owner)
        ->get(route('admin.activity-log.index', ['action' => 'setting.updated']))
        ->assertInertia(function (Assert $page) {
            $objects = collect($page->toArray()['props']['logs']['data'])->pluck('object_id')->all();

            expect($objects)->toContain('promo.max_vouchers', 'refund.approval_threshold');
        });
});

it('AC-15.7 tidak mencatat apa pun bila tidak ada nilai yang berubah', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->patch(route('admin.settings.update'), settingsPayload())
        ->assertRedirect(route('admin.settings.index'))
        ->assertSessionHas('status', 'Tidak ada perubahan pengaturan.');

    expect(ActivityLog::query()->where('action', 'setting.updated')->count())->toBe(0);
});

it('AC-15.8 menolak tipe nilai yang salah tanpa menyimpan sebagian perubahan', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->patch(route('admin.settings.update'), settingsPayload([
            'cod.areas' => 'AREA-COD-9',
            'cod.max_order_value' => 'satu juta',
            'shipping.mock_rates' => 'bukan json',
        ]))
        ->assertSessionHasErrors(['cod.max_order_value', 'shipping.mock_rates']);

    expect(app(Settings::class)->get('cod.areas'))->toBe(['AREA-COD-1', 'AREA-COD-2'])
        ->and(app(Settings::class)->get('cod.max_order_value'))->toBe(1_500_000);

    expect(ActivityLog::query()->where('action', 'setting.updated')->count())->toBe(0);
});

it('AC-15.8 menolak array pada input teks JSON tanpa menyimpan perubahan', function () {
    $before = app(Settings::class)->get('shipping.mock_rates');
    $payload = settingsPayload();
    $payload['values']['shipping.mock_rates'] = ['same_area_per_kg' => 1];

    $this->actingAs(User::factory()->owner()->create())
        ->patch(route('admin.settings.update'), $payload)
        ->assertSessionHasErrors('shipping.mock_rates');

    expect(app(Settings::class)->get('shipping.mock_rates'))->toBe($before)
        ->and(ActivityLog::query()->where('action', 'setting.updated')->count())->toBe(0);
});

it('AC-15.8 menolak key setting yang tidak dikenal', function () {
    $owner = User::factory()->owner()->create();
    $payload = settingsPayload();
    $payload['values']['agent.levels'] = [['code' => 'platinum', 'label' => 'Platinum']];

    $this->actingAs($owner)
        ->patch(route('admin.settings.update'), $payload)
        ->assertSessionHasErrors('values');

    expect(ActivityLog::query()->where('action', 'setting.updated')->count())->toBe(0);
});

it('AC-15.8 membatalkan seluruh perubahan bila pencatatan audit gagal', function () {
    $this->app->instance(AuditLog::class, new class implements AuditLog
    {
        public function record(
            ?int $actorId,
            ?string $actorRole,
            string $action,
            string $objectType,
            ?string $objectId = null,
            ?array $before = null,
            ?array $after = null,
            ?string $reason = null,
            ?string $ipAddress = null,
            ?string $reference = null,
        ): void {
            throw new RuntimeException('Activity log sedang tidak tersedia.');
        }
    });

    $owner = User::factory()->owner()->create();
    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($owner)->patch(
        route('admin.settings.update'),
        settingsPayload(['cod.max_order_value' => 1_900_000]),
    ))->toThrow(RuntimeException::class);

    expect(app(Settings::class)->get('cod.max_order_value'))->toBe(1_500_000);
});
