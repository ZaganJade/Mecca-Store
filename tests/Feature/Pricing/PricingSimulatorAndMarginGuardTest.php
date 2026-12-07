<?php

use App\Models\User;
use App\Modules\Administration\Domain\ActivityLog;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Pricing\Actions\PublishHppVersion;
use App\Modules\Pricing\Domain\HppComponentType;
use App\Modules\Pricing\Domain\PriceApproval;
use App\Modules\Pricing\Domain\PriceApprovalStatus;
use App\Modules\Pricing\Domain\PriceChannel;
use Carbon\CarbonImmutable;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

// Story 10.2 — Pricing Simulator dan Margin Guard (AC-10.3, AC-10.5)

beforeEach(function () {
    $this->withoutVite();
    $this->seed(SettingsSeeder::class);
    $this->owner = User::factory()->owner()->create();
    $this->variant = ProductVariant::factory()->create([
        'sku' => 'SIM-BATIK-M',
        'price_retail' => 200_000,
    ]);
});

function seedActiveHppForSimulator(ProductVariant $variant, User $owner, int $bahan = 70_000, bool $complete = true): void
{
    $components = [
        ['component' => HppComponentType::Bahan, 'amount' => $bahan],
    ];

    if ($complete) {
        $components[] = ['component' => HppComponentType::Aksesori, 'amount' => 10_000];
        $components[] = ['component' => HppComponentType::TenagaKerja, 'amount' => 15_000];
        $components[] = ['component' => HppComponentType::Packaging, 'amount' => 5_000];
    }

    app(PublishHppVersion::class)->handle(
        variant: $variant,
        components: $components,
        effectiveFrom: CarbonImmutable::now()->subDay(),
        actor: $owner,
    );
}

it('AC-10.3 menghitung margin bps dan profit per unit dari versi HPP aktif (mode harga dan mode markup)', function () {
    // Total HPP aktif = 100_000 (lengkap).
    seedActiveHppForSimulator($this->variant, $this->owner, bahan: 70_000, complete: true);

    // Mode harga: harga 200_000 -> profit 100_000, margin 5000 bps (50%), di atas floor retail 3000 bps.
    $this->actingAs($this->owner)
        ->get(route('admin.pricing.simulator', [
            'variant_id' => $this->variant->id,
            'channel' => 'retail',
            'mode' => 'price',
            'price' => 200_000,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/pricing/simulator/index')
            ->where('simulation.hpp', 100_000)
            ->where('simulation.hpp_complete', true)
            ->where('simulation.simulated_price', 200_000)
            ->where('simulation.profit_per_unit', 100_000)
            ->where('simulation.margin_bps', 5000)
            ->where('simulation.floor_margin_bps', SettingsSeeder::values()['pricing.floor_margin_retail_bps'])
            ->where('simulation.below_floor', false)
            ->where('simulation.requires_approval', false)
        );

    // Mode markup: markup 2500 bps (25%) dari HPP 100_000 -> harga 125_000, profit 25_000, margin 2000 bps (20% < floor 30%).
    $this->actingAs($this->owner)
        ->get(route('admin.pricing.simulator', [
            'variant_id' => $this->variant->id,
            'channel' => 'retail',
            'mode' => 'markup',
            'markup_bps' => 2500,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/pricing/simulator/index')
            ->where('simulation.simulated_price', 125_000)
            ->where('simulation.profit_per_unit', 25_000)
            ->where('simulation.margin_bps', 2000)
            ->where('simulation.below_floor', true)
            ->where('simulation.requires_approval', true)
        );
});

it('AC-10.3 menandai peringatan saat HPP belum ada atau berstatus incomplete', function () {
    // Belum ada versi HPP.
    $this->actingAs($this->owner)
        ->get(route('admin.pricing.simulator', [
            'variant_id' => $this->variant->id,
            'price' => 200_000,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/pricing/simulator/index')
            ->where('simulation.hpp', null)
            ->where('simulation.margin_bps', null)
            ->has('simulation.warnings', 1)
        );

    // Versi HPP tidak lengkap (hanya bahan).
    seedActiveHppForSimulator($this->variant, $this->owner, bahan: 70_000, complete: false);

    $this->actingAs($this->owner)
        ->get(route('admin.pricing.simulator', [
            'variant_id' => $this->variant->id,
            'price' => 200_000,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('simulation.hpp', 70_000)
            ->where('simulation.hpp_complete', false)
            ->where('simulation.margin_bps', 6500)
            ->has('simulation.warnings', 1)
        );
});

it('AC-10.5 membaca floor dari Settings dan mewajibkan approval price_below_floor saat margin di bawah floor', function () {
    // Total HPP = 100_000. Ubah setting floor agen menjadi 2000 bps (20%) untuk memastikan bukan literal.
    seedActiveHppForSimulator($this->variant, $this->owner, bahan: 70_000, complete: true);
    DB::table('settings')->where('key', 'pricing.floor_margin_agent_bps')->update(['value' => json_encode(2000)]);

    // Harga 120_000 -> profit 20_000 -> margin 1667 bps (< 2000 bps).
    $this->actingAs($this->owner)
        ->get(route('admin.pricing.simulator', [
            'variant_id' => $this->variant->id,
            'channel' => PriceChannel::Agent->value,
            'price' => 120_000,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('simulation.floor_margin_bps', 2000)
            ->where('simulation.margin_bps', 1667)
            ->where('simulation.below_floor', true)
            ->where('simulation.requires_approval', true)
        );

    // Ajukan approval price_below_floor.
    $this->actingAs($this->owner)
        ->post(route('admin.pricing.approvals.store'), [
            'product_variant_id' => $this->variant->id,
            'channel' => PriceChannel::Agent->value,
            'proposed_price' => 120_000,
            'reason' => 'Promo khusus pembukaan agen baru',
        ])
        ->assertRedirect();

    $approval = PriceApproval::query()->sole();

    expect($approval)
        ->approval_type->toBe(PriceApproval::TYPE_BELOW_FLOOR)
        ->status->toBe(PriceApprovalStatus::Pending)
        ->margin_bps->toBe(1667)
        ->floor_margin_bps->toBe(2000)
        ->and(ActivityLog::query()->where('action', 'pricing.approval_requested')->count())->toBe(1);

    // Harga memenuhi floor ditolak masuk antrean approval.
    $this->actingAs($this->owner)
        ->post(route('admin.pricing.approvals.store'), [
            'product_variant_id' => $this->variant->id,
            'channel' => PriceChannel::Agent->value,
            'proposed_price' => 150_000,
            'reason' => 'Tidak seharusnya perlu approval',
        ])
        ->assertSessionHasErrors('approval');

    // Owner menyetujui approval dan masuk audit log; transisi ulang ditolak server-side.
    $this->actingAs($this->owner)
        ->post(route('admin.pricing.approvals.approve', $approval), [
            'decision_reason' => 'Disetujui untuk volume tinggi',
        ])
        ->assertRedirect(route('admin.pricing.simulator'));

    expect($approval->refresh())
        ->status->toBe(PriceApprovalStatus::Approved)
        ->decided_by->toBe($this->owner->id)
        ->and(ActivityLog::query()->where('action', 'pricing.approval_approved')->count())->toBe(1);

    // Transisi ulang dari Approved ke Rejected ditolak server-side (AD-2).
    $this->actingAs($this->owner)
        ->post(route('admin.pricing.approvals.reject', $approval), [
            'decision_reason' => 'Batal',
        ])
        ->assertSessionHasErrors('decision_reason');

    expect($approval->refresh()->status)->toBe(PriceApprovalStatus::Approved);
});

it('AC-10.5 mewajibkan alasan saat menolak approval dan membatasi akses hanya untuk owner', function () {
    seedActiveHppForSimulator($this->variant, $this->owner, bahan: 70_000, complete: true);

    $this->actingAs($this->owner)
        ->post(route('admin.pricing.approvals.store'), [
            'product_variant_id' => $this->variant->id,
            'channel' => PriceChannel::Retail->value,
            'proposed_price' => 120_000,
            'reason' => 'Clearance',
        ])
        ->assertRedirect();

    $approval = PriceApproval::query()->sole();

    // Tolak tanpa alasan ditolak.
    $this->actingAs($this->owner)
        ->post(route('admin.pricing.approvals.reject', $approval), [
            'decision_reason' => '',
        ])
        ->assertSessionHasErrors('decision_reason');

    expect($approval->refresh()->status)->toBe(PriceApprovalStatus::Pending);

    // Tolak dengan alasan berhasil dan dicatat di audit log.
    $this->actingAs($this->owner)
        ->post(route('admin.pricing.approvals.reject', $approval), [
            'decision_reason' => 'Margin terlalu tipis',
        ])
        ->assertRedirect(route('admin.pricing.simulator'));

    expect($approval->refresh()->status)->toBe(PriceApprovalStatus::Rejected)
        ->and(ActivityLog::query()->where('action', 'pricing.approval_rejected')->count())->toBe(1);

    // Admin operasional tidak boleh mengakses pricing simulator maupun approval.
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get(route('admin.pricing.simulator'))->assertForbidden();
    $this->actingAs($admin)->post(route('admin.pricing.approvals.store'), [
        'product_variant_id' => $this->variant->id,
        'channel' => PriceChannel::Retail->value,
        'proposed_price' => 120_000,
        'reason' => 'Coba bypass',
    ])->assertForbidden();
});

it('AC-10.5 leaves the agent current-price baseline unknown when no level is selected', function () {
    seedActiveHppForSimulator($this->variant, $this->owner, bahan: 70_000, complete: true);
    DB::table('settings')->where('key', 'pricing.floor_margin_agent_bps')->update(['value' => json_encode(2000)]);

    $this->actingAs($this->owner)->post(route('admin.pricing.approvals.store'), [
        'product_variant_id' => $this->variant->id,
        'channel' => PriceChannel::Agent->value,
        'proposed_price' => 120_000,
        'reason' => 'Approval agen tanpa level khusus',
    ])->assertRedirect();

    expect(PriceApproval::query()->sole()->current_price)->toBeNull();
});

it('SEC-11 masks the client IP for approval requests and decisions', function () {
    seedActiveHppForSimulator($this->variant, $this->owner, bahan: 70_000, complete: true);
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.42'])->actingAs($this->owner)
        ->post(route('admin.pricing.approvals.store'), [
            'product_variant_id' => $this->variant->id,
            'channel' => PriceChannel::Retail->value,
            'proposed_price' => 120_000,
            'reason' => 'Clearance',
        ])->assertRedirect();
    $approval = PriceApproval::query()->sole();

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.27'])->actingAs($this->owner)
        ->post(route('admin.pricing.approvals.approve', $approval), [
            'decision_reason' => 'Disetujui',
        ])->assertRedirect();

    expect(ActivityLog::query()->where('action', 'pricing.approval_requested')->sole()->ip_address_masked)
        ->toBe('203.0.113.xxx')
        ->and(ActivityLog::query()->where('action', 'pricing.approval_approved')->sole()->ip_address_masked)
        ->toBe('198.51.100.xxx');
});
