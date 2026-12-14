<?php

use App\Models\User;
use App\Modules\Administration\Domain\ActivityLog;
use App\Modules\Catalog\Domain\Category;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Promotion\Actions\CreateVoucher;
use App\Modules\Promotion\Domain\Voucher;
use App\Modules\Promotion\Domain\VoucherTargetType;
use App\Modules\Promotion\Domain\VoucherType;
use Database\Seeders\SettingsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

// Story 13.1 — Kelola Voucher (AC-13.1, AC-13.7)

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
    $this->withoutVite();
    $this->owner = User::factory()->owner()->create();
});

function voucherData(array $overrides = []): array
{
    return array_merge([
        'code' => 'MAROON10',
        'name' => 'Diskon Maroon',
        'type' => 'item',
        'value' => 30_000,
        'min_spend' => 150_000,
        'total_quota' => 50,
        'per_user_quota' => 2,
        'starts_at' => '2026-12-08',
        'ends_at' => '2026-12-31',
        'is_active' => true,
        'targets' => [],
    ], $overrides);
}

it('AC-13.1 creates an item voucher with period quota minimum spend and targets', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->create(['category_id' => $category->id]);

    $this->actingAs($this->owner)
        ->post(route('admin.vouchers.store'), voucherData([
            'code' => 'maroon10',
            'targets' => [
                ['target_type' => 'product', 'target_id' => $product->id],
                ['target_type' => 'category', 'target_id' => $category->id],
            ],
        ]))
        ->assertRedirect(route('admin.vouchers.index'))
        ->assertSessionHas('status');

    $voucher = Voucher::query()->sole();

    expect($voucher->code)->toBe('MAROON10')
        ->and($voucher->type)->toBe(VoucherType::Item)
        ->and($voucher->value)->toBe(30_000)
        ->and($voucher->min_spend)->toBe(150_000)
        ->and($voucher->total_quota)->toBe(50)
        ->and($voucher->per_user_quota)->toBe(2)
        ->and($voucher->is_active)->toBeTrue()
        ->and($voucher->created_by)->toBe($this->owner->id);

    // Tanggal admin (Asia/Jakarta) disimpan UTC dan inklusif sampai akhir hari.
    expect($voucher->starts_at->utc()->toDateTimeString())->toBe('2026-12-07 17:00:00')
        ->and($voucher->ends_at->utc()->toDateTimeString())->toBe('2026-12-31 16:59:59');

    expect($voucher->targets)->toHaveCount(2);
    $this->assertDatabaseHas('voucher_targets', [
        'voucher_id' => $voucher->id,
        'target_type' => 'product',
        'target_id' => $product->id,
    ]);
    $this->assertDatabaseHas('voucher_targets', [
        'voucher_id' => $voucher->id,
        'target_type' => 'category',
        'target_id' => $category->id,
    ]);

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'voucher.created',
        'object_type' => 'voucher',
        'object_id' => (string) $voucher->id,
        'actor_id' => $this->owner->id,
        'actor_role' => 'owner',
    ]);

    $log = ActivityLog::query()->where('action', 'voucher.created')->sole();
    expect($log->after_state['code'])->toBe('MAROON10')
        ->and($log->after_state['targets'])->toHaveCount(2);
});

it('AC-13.1 creates a free shipping voucher and reads quota default from settings', function () {
    DB::table('settings')
        ->where('key', 'promo.default_per_user_limit')
        ->update(['value' => json_encode(3)]);

    $this->actingAs($this->owner)
        ->post(route('admin.vouchers.store'), voucherData([
            'code' => 'ONGKIR20',
            'name' => 'Subsidi ongkir',
            'type' => 'free_shipping',
            'value' => 20_000,
            'per_user_quota' => null,
        ]))
        ->assertRedirect(route('admin.vouchers.index'));

    $voucher = Voucher::query()->sole();

    expect($voucher->type)->toBe(VoucherType::FreeShipping)
        ->and($voucher->value)->toBe(20_000)
        ->and($voucher->per_user_quota)->toBe(3);

    $this->get(route('admin.vouchers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/promotion/vouchers/index')
            ->has('vouchers.data', 1)
            ->where('vouchers.data.0.code', 'ONGKIR20')
            ->where('vouchers.data.0.type_label', 'Subsidi ongkir')
            ->where('defaults.per_user_quota', 3)
            ->has('products')
            ->has('categories'));
});

it('AC-13.1 rejects invalid voucher policies and unknown targets', function () {
    $existing = Voucher::factory()->create(['code' => 'DUPLICATE']);
    $product = Product::factory()->create();

    $this->actingAs($this->owner);

    // Kode unik, dinormalisasi ke huruf besar.
    $this->post(route('admin.vouchers.store'), voucherData(['code' => 'duplicate']))
        ->assertSessionHasErrors('code');

    // Kuota per pengguna tidak boleh melebihi kuota total.
    $this->post(route('admin.vouchers.store'), voucherData([
        'code' => 'QUOTA',
        'total_quota' => 2,
        'per_user_quota' => 3,
    ]))->assertSessionHasErrors('per_user_quota');

    // Periode harus valid.
    $this->post(route('admin.vouchers.store'), voucherData([
        'code' => 'PERIODE',
        'starts_at' => '2026-12-31',
        'ends_at' => '2026-12-01',
    ]))->assertSessionHasErrors('ends_at');

    // Nilai uang integer rupiah, bukan pecahan atau nol.
    $this->post(route('admin.vouchers.store'), voucherData([
        'code' => 'NILAI',
        'value' => 0,
    ]))->assertSessionHasErrors('value');

    $this->post(route('admin.vouchers.store'), voucherData([
        'code' => 'PECAHAN',
        'value' => 10_000.5,
    ]))->assertSessionHasErrors('value');

    // Target harus ada dan sesuai jenisnya.
    $this->post(route('admin.vouchers.store'), voucherData([
        'code' => 'TARGET',
        'targets' => [['target_type' => 'product', 'target_id' => 999_999]],
    ]))->assertSessionHasErrors('targets');

    $this->post(route('admin.vouchers.store'), voucherData([
        'code' => 'TARGET2',
        'targets' => [['target_type' => 'product', 'target_id' => $product->id + 999]],
    ]))->assertSessionHasErrors('targets');

    expect(Voucher::query()->count())->toBe(1)
        ->and($existing->targets()->count())->toBe(0);
});

it('AC-13.1 lets owner and admin staff manage vouchers but denies shoppers', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.vouchers.index'))
        ->assertOk();

    $this->post(route('admin.vouchers.store'), voucherData(['code' => 'STAFF10']))
        ->assertRedirect(route('admin.vouchers.index'));

    expect(Voucher::query()->count())->toBe(1);
    $this->assertDatabaseHas('activity_logs', [
        'action' => 'voucher.created',
        'actor_id' => $admin->id,
        'actor_role' => 'admin',
    ]);

    foreach ([
        User::factory()->create(),
        User::factory()->agent()->create(),
    ] as $user) {
        $this->actingAs($user)
            ->get(route('admin.vouchers.index'))
            ->assertForbidden();
        $this->post(route('admin.vouchers.store'), voucherData(['code' => 'NOPE']))
            ->assertForbidden();
    }

    auth()->forgetGuards();
    $this->get(route('admin.vouchers.index'))->assertRedirect(route('login'));

    expect(fn () => app(CreateVoucher::class)->handle(
        User::factory()->create(),
        voucherData(['code' => 'SHOPPER']),
    ))->toThrow(AuthorizationException::class);

    expect(Voucher::query()->count())->toBe(1);
});

it('AC-13.7 records voucher updates with before and after state', function () {
    $voucher = Voucher::factory()->create([
        'code' => 'EDITME',
        'name' => 'Nama lama',
        'total_quota' => 100,
        'per_user_quota' => 1,
    ]);
    $category = Category::factory()->create();

    $this->actingAs($this->owner)
        ->put(route('admin.vouchers.update', $voucher), voucherData([
            'code' => 'DIUBAH',
            'name' => 'Nama baru',
            'value' => 25_000,
            'total_quota' => 40,
            'per_user_quota' => 2,
            'targets' => [
                ['target_type' => 'category', 'target_id' => $category->id],
            ],
        ]))
        ->assertRedirect(route('admin.vouchers.index'))
        ->assertSessionHas('status');

    $voucher->refresh();

    // Kode tetap; field kebijakan dan target berubah.
    expect($voucher->code)->toBe('EDITME')
        ->and($voucher->name)->toBe('Nama baru')
        ->and($voucher->value)->toBe(25_000)
        ->and($voucher->total_quota)->toBe(40)
        ->and($voucher->per_user_quota)->toBe(2)
        ->and($voucher->targets()->count())->toBe(1)
        ->and($voucher->targets()->sole()->target_type)->toBe(VoucherTargetType::Category);

    $log = ActivityLog::query()->where('action', 'voucher.updated')->sole();

    expect($log->before_state['total_quota'])->toBe(100)
        ->and($log->before_state['name'])->toBe('Nama lama')
        ->and($log->after_state['total_quota'])->toBe(40)
        ->and($log->after_state['name'])->toBe('Nama baru')
        ->and($log->after_state['targets'])->toBe([
            ['target_type' => 'category', 'target_id' => $category->id],
        ]);
});

it('AC-13.7 records activation changes and is idempotent', function () {
    $voucher = Voucher::factory()->create(['is_active' => true]);

    $this->actingAs($this->owner)
        ->patch(route('admin.vouchers.active', $voucher), ['is_active' => false])
        ->assertRedirect();

    expect($voucher->refresh()->is_active)->toBeFalse();
    $this->assertDatabaseHas('activity_logs', [
        'action' => 'voucher.deactivated',
        'object_id' => (string) $voucher->id,
    ]);

    // Menekan tombol yang sama dua kali tidak menambah log baru.
    $this->patch(route('admin.vouchers.active', $voucher), ['is_active' => false])
        ->assertRedirect();

    expect(ActivityLog::query()->where('action', 'voucher.deactivated')->count())->toBe(1);
});

it('AC-13.1 renders the edit page with voucher and target options', function () {
    $product = Product::factory()->create(['name' => 'Produk Target']);
    $voucher = Voucher::factory()->freeShipping()->create(['code' => 'FREE20']);
    $voucher->targets()->create([
        'target_type' => 'product',
        'target_id' => $product->id,
    ]);

    $this->actingAs($this->owner)
        ->get(route('admin.vouchers.edit', $voucher))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/promotion/vouchers/edit')
            ->where('voucher.code', 'FREE20')
            ->where('voucher.type', 'free_shipping')
            ->where('voucher.type_label', 'Subsidi ongkir')
            ->has('voucher.targets', 1)
            ->has('products')
            ->has('categories')
            ->has('defaults.max_vouchers.item')
            ->has('defaults.max_vouchers.free_shipping'));
});

it('rejects a configured per-user quota above the total quota when creating a voucher', function () {
    DB::table('settings')
        ->where('key', 'promo.default_per_user_limit')
        ->update(['value' => json_encode(3)]);

    $this->actingAs($this->owner)
        ->post(route('admin.vouchers.store'), voucherData([
            'code' => 'OVERQUOTA',
            'total_quota' => 2,
            'per_user_quota' => null,
        ]))
        ->assertSessionHasErrors('per_user_quota');

    expect(Voucher::query()->exists())->toBeFalse();
});

it('rejects lowering total quota below the retained per-user quota', function () {
    $voucher = Voucher::factory()->create([
        'code' => 'RETAINED',
        'total_quota' => 3,
        'per_user_quota' => 3,
    ]);

    $category = Category::factory()->create();
    $voucher->targets()->create([
        'target_type' => 'category',
        'target_id' => $category->id,
    ]);
    $this->actingAs($this->owner)
        ->put(route('admin.vouchers.update', $voucher), voucherData([
            'code' => 'RETAINED',
            'total_quota' => 2,
            'per_user_quota' => null,
            'targets' => [],
        ]))
        ->assertSessionHasErrors('per_user_quota');

    $voucher->refresh();
    expect($voucher->total_quota)->toBe(3)
        ->and($voucher->per_user_quota)->toBe(3)
        ->and($voucher->targets()->sole()->target_id)->toBe($category->id);
});

it('records masked client IPs for voucher creation updates and activation changes', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.42'])
        ->actingAs($this->owner)
        ->post(route('admin.vouchers.store'), voucherData(['code' => 'AUDITIP']))
        ->assertRedirect(route('admin.vouchers.index'));

    $voucher = Voucher::query()->sole();

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.27'])
        ->actingAs($this->owner)
        ->put(route('admin.vouchers.update', $voucher), voucherData([
            'code' => 'AUDITIP',
            'name' => 'Updated voucher',
        ]))
        ->assertRedirect(route('admin.vouchers.index'));

    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.15'])
        ->actingAs($this->owner)
        ->patch(route('admin.vouchers.active', $voucher), ['is_active' => false])
        ->assertRedirect();

    expect(ActivityLog::query()->where('action', 'voucher.created')->sole()->ip_address_masked)
        ->toBe('203.0.113.xxx')
        ->and(ActivityLog::query()->where('action', 'voucher.updated')->sole()->ip_address_masked)
        ->toBe('198.51.100.xxx')
        ->and(ActivityLog::query()->where('action', 'voucher.deactivated')->sole()->ip_address_masked)
        ->toBe('192.0.2.xxx');
});

it('redacts IPv6 addresses entirely in voucher audit logs', function () {
    $ipv6 = '2001:db8:abcd:1234:5678:9abc:def0:1234';

    $this->withServerVariables(['REMOTE_ADDR' => $ipv6])
        ->actingAs($this->owner)
        ->post(route('admin.vouchers.store'), voucherData(['code' => 'IPV6AUDIT']))
        ->assertRedirect(route('admin.vouchers.index'));

    $maskedIp = ActivityLog::query()->where('action', 'voucher.created')->sole()->ip_address_masked;

    expect($maskedIp)->toBe('[masked IPv6]')
        ->and($maskedIp)->not->toContain('2001:db8');
});

it('keeps inactive existing targets valid but excludes them from target options', function () {
    $inactiveCategory = Category::factory()->inactive()->create();
    $inactiveProduct = Product::factory()->inactive()->create(['category_id' => $inactiveCategory->id]);
    $activeCategory = Category::factory()->create();
    $activeProduct = Product::factory()->create(['category_id' => $activeCategory->id]);

    $this->actingAs($this->owner)
        ->post(route('admin.vouchers.store'), voucherData([
            'code' => 'INACTIVE-TARGET',
            'targets' => [
                ['target_type' => 'product', 'target_id' => $inactiveProduct->id],
                ['target_type' => 'category', 'target_id' => $inactiveCategory->id],
            ],
        ]))
        ->assertRedirect(route('admin.vouchers.index'));

    $voucher = Voucher::query()->sole();
    expect($voucher->targets)->toHaveCount(2);

    $this->actingAs($this->owner)
        ->get(route('admin.vouchers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/promotion/vouchers/index')
            ->has('products', 1)
            ->where('products.0.id', $activeProduct->id)
            ->has('categories', 1)
            ->where('categories.0.id', $activeCategory->id));
});

it('UC-019 warns when an active voucher overlaps another of the same type and target', function () {
    $this->actingAs($this->owner)
        ->post(route('admin.vouchers.store'), voucherData(['code' => 'SEMUA10']))
        ->assertSessionMissing('warning');

    $this->actingAs($this->owner)
        ->post(route('admin.vouchers.store'), voucherData(['code' => 'SEMUA15', 'starts_at' => '2026-12-20', 'ends_at' => '2027-01-10']))
        ->assertRedirect(route('admin.vouchers.index'))
        ->assertSessionHas('warning', fn (string $message) => str_contains($message, 'SEMUA10'));

    // Tipe berbeda atau periode tidak beririsan tidak memicu warning.
    $this->actingAs($this->owner)
        ->post(route('admin.vouchers.store'), voucherData(['code' => 'ONGKIR5', 'type' => 'free_shipping', 'value' => 5_000]))
        ->assertSessionMissing('warning');

    $this->actingAs($this->owner)
        ->post(route('admin.vouchers.store'), voucherData(['code' => 'JAN10', 'starts_at' => '2027-02-01', 'ends_at' => '2027-02-28']))
        ->assertSessionMissing('warning');

    expect(Voucher::query()->count())->toBe(4);
});
