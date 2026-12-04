<?php

use App\Models\User;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Actions\CreateStockOpname;
use App\Modules\Inventory\Actions\DecideStockOpname;
use App\Modules\Inventory\Actions\RecordStockMovement;
use App\Modules\Inventory\Actions\SubmitStockOpname;
use App\Modules\Inventory\Domain\Exceptions\StockOpnameViolation;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Inventory\Domain\StockMovement;
use App\Modules\Inventory\Domain\StockMovementType;
use App\Modules\Inventory\Domain\StockOpname;
use App\Modules\Inventory\Domain\StockOpnameStatus;
use App\Modules\Pricing\Domain\HppComponent;
use App\Modules\Pricing\Domain\HppComponentType;
use App\Modules\Pricing\Domain\HppVersion;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

// Story 9.2 — Stock Opname dengan Approval (AC-9.3, AC-9.4, AC-9.7)

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
});

/**
 * SKU dengan saldo awal dan HPP tertentu supaya nilai variance terukur.
 */
function opnameVariant(int $onHand = 10, int $hpp = 50_000): ProductVariant
{
    $variant = ProductVariant::factory()->create();

    app(RecordStockMovement::class)->handle($variant->id, StockMovementType::In, $onHand, reason: 'Stok awal');

    $version = HppVersion::query()->create([
        'product_variant_id' => $variant->id,
        'version_no' => 1,
        'effective_from' => now()->subDay(),
        'total' => $hpp,
        'is_complete' => true,
        'created_at' => now(),
    ]);

    HppComponent::query()->create([
        'hpp_version_id' => $version->id,
        'component' => HppComponentType::Bahan->value,
        'label' => 'Bahan',
        'amount' => $hpp,
    ]);

    return $variant;
}

function onHandOf(ProductVariant $variant): int
{
    return (int) StockBalance::query()->where('product_variant_id', $variant->id)->value('on_hand');
}

it('AC-9.3 menghitung variance saat opname diajukan', function () {
    $admin = User::factory()->admin()->create();
    $variant = opnameVariant(onHand: 10);

    $opname = app(CreateStockOpname::class)->handle($admin, [$variant->id => 8], 'Opname mingguan');

    expect($opname->status)->toBe(StockOpnameStatus::Draft)
        ->and(onHandOf($variant))->toBe(10);

    $opname = app(SubmitStockOpname::class)->handle($opname, $admin);

    $line = $opname->lines()->firstOrFail();

    expect($line->system_on_hand)->toBe(10)
        ->and($line->counted_on_hand)->toBe(8)
        ->and($line->variance)->toBe(-2)
        // Selisih 2 pcs tidak melewati ambang qty; nilai 100.000 < 200.000.
        ->and($line->variance_value)->toBe(100_000)
        ->and($opname->status)->toBe(StockOpnameStatus::Submitted);

    // Belum ada mutasi saldo sebelum owner memutuskan.
    expect(onHandOf($variant))->toBe(10)
        ->and(StockMovement::query()->where('type', StockMovementType::Adjust)->count())->toBe(0);
});

it('AC-9.3 meminta approval owner bila variance melewati ambang kuantitas', function () {
    $admin = User::factory()->admin()->create();
    $variant = opnameVariant(onHand: 10);

    // Fixture PRD 12A: > 2 pcs per SKU butuh approval.
    $opname = app(CreateStockOpname::class)->handle($admin, [$variant->id => 5]);
    $opname = app(SubmitStockOpname::class)->handle($opname, $admin);

    expect($opname->status)->toBe(StockOpnameStatus::PendingApproval)
        ->and($opname->lines()->firstOrFail()->variance)->toBe(-5);
});

it('AC-9.4 permintaan approval dipicu ambang nilai walau kuantitas kecil', function () {
    $admin = User::factory()->admin()->create();
    $variant = opnameVariant(onHand: 10, hpp: 150_000);

    // Selisih 2 pcs = 300.000 > 200.000 sehingga butuh approval.
    $opname = app(CreateStockOpname::class)->handle($admin, [$variant->id => 8]);
    $opname = app(SubmitStockOpname::class)->handle($opname, $admin);

    expect($opname->status)->toBe(StockOpnameStatus::PendingApproval);
});

it('AC-9.4 approval owner menghasilkan movement ADJUST dan mengubah saldo', function () {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    $variant = opnameVariant(onHand: 10);

    $opname = app(CreateStockOpname::class)->handle($admin, [$variant->id => 13]);
    $opname = app(SubmitStockOpname::class)->handle($opname, $admin);
    expect($opname->status)->toBe(StockOpnameStatus::PendingApproval);

    $opname = app(DecideStockOpname::class)->approve($opname, $owner, 'Sudah dicek gudang');

    $movement = StockMovement::query()->where('type', StockMovementType::Adjust)->sole();

    expect($opname->status)->toBe(StockOpnameStatus::Applied)
        ->and($opname->decided_by)->toBe($owner->id)
        ->and(onHandOf($variant))->toBe(13)
        ->and($movement->quantity)->toBe(3)
        ->and($movement->reason)->toBe('Sudah dicek gudang')
        ->and($movement->reference_type)->toBe('stock_opname')
        ->and($movement->reference_id)->toBe($opname->id);
});

it('AC-9.4 hanya owner yang boleh memutuskan opname', function () {
    $admin = User::factory()->admin()->create();
    $variant = opnameVariant(onHand: 10);

    $opname = app(CreateStockOpname::class)->handle($admin, [$variant->id => 12]);
    $opname = app(SubmitStockOpname::class)->handle($opname, $admin);

    expect(fn () => app(DecideStockOpname::class)->approve($opname, $admin))
        ->toThrow(StockOpnameViolation::class, 'Hanya owner yang boleh memutuskan opname.');

    expect(onHandOf($variant))->toBe(10);
});

it('AC-9.7 opname yang ditolak tidak mengubah saldo', function () {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    $variant = opnameVariant(onHand: 10);

    $opname = app(CreateStockOpname::class)->handle($admin, [$variant->id => 4]);
    $opname = app(SubmitStockOpname::class)->handle($opname, $admin);

    $opname = app(DecideStockOpname::class)->reject($opname, $owner, 'Selisih tidak wajar');

    expect($opname->status)->toBe(StockOpnameStatus::Rejected)
        ->and($opname->decision_reason)->toBe('Selisih tidak wajar')
        ->and(onHandOf($variant))->toBe(10)
        ->and(StockMovement::query()->where('type', StockMovementType::Adjust)->count())->toBe(0);
});

it('AC-9.7 opname yang dibatalkan tidak mengubah saldo', function () {
    $admin = User::factory()->admin()->create();
    $variant = opnameVariant(onHand: 10);

    $opname = app(CreateStockOpname::class)->handle($admin, [$variant->id => 2]);
    $opname = app(SubmitStockOpname::class)->handle($opname, $admin);
    $opname = app(DecideStockOpname::class)->cancel($opname, $admin, 'Salah input');

    expect($opname->status)->toBe(StockOpnameStatus::Cancelled)
        ->and(onHandOf($variant))->toBe(10)
        ->and(StockMovement::query()->where('type', StockMovementType::Adjust)->count())->toBe(0);
});

it('AC-9.4 penolakan wajib alasan', function () {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    $variant = opnameVariant(onHand: 10);

    $opname = app(CreateStockOpname::class)->handle($admin, [$variant->id => 11]);
    $opname = app(SubmitStockOpname::class)->handle($opname, $admin);

    expect(fn () => app(DecideStockOpname::class)->reject($opname, $owner, '   '))
        ->toThrow(StockOpnameViolation::class, 'Alasan wajib diisi');
});

it('menolak transisi status yang tidak valid', function () {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    $variant = opnameVariant(onHand: 10);

    $opname = app(CreateStockOpname::class)->handle($admin, [$variant->id => 10]);
    $opname = app(SubmitStockOpname::class)->handle($opname, $admin);
    $opname = app(DecideStockOpname::class)->approve($opname, $owner);

    expect(fn () => app(DecideStockOpname::class)->approve($opname, $owner))
        ->toThrow(StockOpnameViolation::class);
});

it('tidak membuat movement untuk baris tanpa selisih', function () {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    $variant = opnameVariant(onHand: 10);

    $opname = app(CreateStockOpname::class)->handle($admin, [$variant->id => 10]);
    $opname = app(SubmitStockOpname::class)->handle($opname, $admin);
    $opname = app(DecideStockOpname::class)->approve($opname, $owner);

    expect($opname->status)->toBe(StockOpnameStatus::Applied)
        ->and(StockMovement::query()->where('type', StockMovementType::Adjust)->count())->toBe(0);
});

it('mencatat opname dan keputusan ke activity log', function () {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    $variant = opnameVariant(onHand: 10);

    $opname = app(CreateStockOpname::class)->handle($admin, [$variant->id => 6]);
    $opname = app(SubmitStockOpname::class)->handle($opname, $admin);
    app(DecideStockOpname::class)->approve($opname, $owner);

    $actions = DB::table('activity_logs')
        ->where('object_type', 'stock_opname')
        ->where('object_id', (string) $opname->id)
        ->pluck('action')
        ->all();

    expect($actions)->toContain('stock_opname.created')
        ->and($actions)->toContain('stock_opname.submitted')
        ->and($actions)->toContain('stock_opname.applied');
});

it('renders the opname list for admin', function () {
    $admin = User::factory()->admin()->create();
    $opname = StockOpname::factory()->pendingApproval()->create(['created_by' => $admin->id]);

    $this->actingAs($admin)
        ->get(route('admin.stock.opnames.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/inventory/opnames/index')
            ->has('opnames.data', 1)
            ->where('opnames.data.0.code', $opname->code)
        );
});

it('renders the opname detail with its lines', function () {
    $admin = User::factory()->admin()->create();
    $variant = opnameVariant(onHand: 10);
    $opname = app(CreateStockOpname::class)->handle($admin, [$variant->id => 7]);

    $this->actingAs($admin)
        ->get(route('admin.stock.opnames.show', $opname))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/inventory/opnames/show')
            ->where('opname.code', $opname->code)
            ->has('opname.lines', 1)
            ->where('opname.lines.0.variance', -3)
            ->where('can_decide', false)
        );
});

it('menyimpan opname lewat HTTP dan mengarahkan ke detail', function () {
    $admin = User::factory()->admin()->create();
    $variant = opnameVariant(onHand: 10);

    $this->actingAs($admin)
        ->post(route('admin.stock.opnames.store'), [
            'notes' => 'Opname awal',
            'counts' => [$variant->id => 8],
        ])
        ->assertRedirect();

    $opname = StockOpname::query()->sole();

    expect($opname->status)->toBe(StockOpnameStatus::Draft)
        ->and($opname->notes)->toBe('Opname awal')
        ->and($opname->lines()->count())->toBe(1);
});

it('menolak pengajuan opname lewat HTTP bila stok fisik negatif', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.stock.opnames.store'), [
            'counts' => [$variant->id => -1],
        ])
        ->assertSessionHasErrors('counts.'.$variant->id);
});

it('admin tidak bisa approve karena route dibatasi owner', function () {
    $admin = User::factory()->admin()->create();
    $variant = opnameVariant(onHand: 10);
    $opname = app(CreateStockOpname::class)->handle($admin, [$variant->id => 3]);
    $opname = app(SubmitStockOpname::class)->handle($opname, $admin);

    $this->actingAs($admin)
        ->post(route('admin.stock.opnames.approve', $opname))
        ->assertForbidden();

    expect(onHandOf($variant))->toBe(10);
});

it('owner bisa approve lewat HTTP dan saldo berubah', function () {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    $variant = opnameVariant(onHand: 10);
    $opname = app(CreateStockOpname::class)->handle($admin, [$variant->id => 12]);
    $opname = app(SubmitStockOpname::class)->handle($opname, $admin);

    $this->actingAs($owner)
        ->post(route('admin.stock.opnames.approve', $opname), ['reason' => 'Cek ulang'])
        ->assertRedirect();

    expect($opname->refresh()->status)->toBe(StockOpnameStatus::Applied)
        ->and(onHandOf($variant))->toBe(12);
});

it('denies customers access to stock opname pages', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.stock.opnames.index'))
        ->assertForbidden();
});

it('menolak approval saat saldo berubah setelah variance dihitung', function () {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    $variant = opnameVariant(onHand: 10);
    $opname = app(CreateStockOpname::class)->handle($admin, [$variant->id => 8]);
    $opname = app(SubmitStockOpname::class)->handle($opname, $admin);
    app(RecordStockMovement::class)->handle($variant->id, StockMovementType::In, 5, reason: 'Penerimaan stok baru');
    expect(fn () => app(DecideStockOpname::class)->approve($opname, $owner))
        ->toThrow(StockOpnameViolation::class, 'Saldo stok berubah');
    expect(onHandOf($variant))->toBe(15)
        ->and($opname->refresh()->status)->not->toBe(StockOpnameStatus::Applied)
        ->and(StockMovement::query()->where('type', StockMovementType::Adjust)->count())->toBe(0);
});

it('menolak approval selama job variance masih mengantre', function () {
    Queue::fake();
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    $variant = opnameVariant(onHand: 10);
    $opname = app(CreateStockOpname::class)->handle($admin, [$variant->id => 8]);
    $opname = app(SubmitStockOpname::class)->handle($opname, $admin);
    expect($opname->status)->toBe(StockOpnameStatus::Submitted);
    expect(fn () => app(DecideStockOpname::class)->approve($opname, $owner))
        ->toThrow(StockOpnameViolation::class, 'Perhitungan selisih');
});
