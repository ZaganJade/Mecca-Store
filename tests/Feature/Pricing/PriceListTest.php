<?php

use App\Models\User;
use App\Modules\Administration\Domain\ActivityLog;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Customer\Domain\AgentProfile;
use App\Modules\Pricing\Actions\PublishHppVersion;
use App\Modules\Pricing\Actions\PublishSkuPrice;
use App\Modules\Pricing\Actions\RequestPriceBelowFloorApproval;
use App\Modules\Pricing\Contracts\AgentPriceQuote;
use App\Modules\Pricing\Contracts\HppLookup;
use App\Modules\Pricing\Contracts\PriceQuote;
use App\Modules\Pricing\Domain\HppComponentType;
use App\Modules\Pricing\Domain\PriceApproval;
use App\Modules\Pricing\Domain\PriceApprovalStatus;
use App\Modules\Pricing\Domain\PriceChannel;
use App\Modules\Pricing\Domain\SkuPriceList;
use Carbon\CarbonImmutable;
use Database\Seeders\AgentLevelSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

// Story 10.3 — Harga Retail dan Price List Agen (AC-10.4, FR-029, AD-14, BRULE-11/13/26)

beforeEach(function () {
    $this->withoutVite();
    $this->seed([SettingsSeeder::class, AgentLevelSeeder::class]);
    $this->owner = User::factory()->owner()->create();
    $this->variant = ProductVariant::factory()->create([
        'sku' => 'PL-BATIK-M',
        'price_retail' => 200_000,
    ]);

    $this->hppVersion = app(PublishHppVersion::class)->handle(
        variant: $this->variant,
        components: [
            ['component' => HppComponentType::Bahan, 'amount' => 70_000],
            ['component' => HppComponentType::Aksesori, 'amount' => 10_000],
            ['component' => HppComponentType::TenagaKerja, 'amount' => 15_000],
            ['component' => HppComponentType::Packaging, 'amount' => 5_000],
        ],
        effectiveFrom: CarbonImmutable::now()->subDay(),
        actor: $this->owner,
    );
});

it('AC-10.4 menerbitkan harga retail dan agen berreferensi versi HPP dengan tanggal efektif dan audit log', function () {
    $today = now()->setTimezone('Asia/Jakarta')->format('Y-m-d');
    $future = now()->setTimezone('Asia/Jakarta')->addDays(7)->format('Y-m-d');

    // Terbitkan harga retail efektif hari ini (HPP 100_000, harga 250_000 -> margin 6000 bps >= 3000 bps).
    $this->actingAs($this->owner)
        ->post(route('admin.pricing.prices.store', $this->variant), [
            'channel' => PriceChannel::Retail->value,
            'price' => 250_000,
            'effective_from' => $today,
            'notes' => 'Harga resmi musim baru',
        ])
        ->assertRedirect(route('admin.pricing.prices.show', $this->variant));

    // Terbitkan harga retail terjadwal masa depan (300_000) — belum boleh mengganti harga aktif hari ini.
    $this->actingAs($this->owner)
        ->post(route('admin.pricing.prices.store', $this->variant), [
            'channel' => PriceChannel::Retail->value,
            'price' => 300_000,
            'effective_from' => $future,
            'notes' => 'Kenaikan bulan depan',
        ])
        ->assertRedirect(route('admin.pricing.prices.show', $this->variant));

    // Terbitkan override harga agen Silver (180_000 -> margin 4444 bps >= floor agen 1500 bps).
    $this->actingAs($this->owner)
        ->post(route('admin.pricing.prices.store', $this->variant), [
            'channel' => PriceChannel::Agent->value,
            'agent_level_code' => 'silver',
            'price' => 180_000,
            'effective_from' => $today,
            'notes' => 'Override harga agen Silver',
        ])
        ->assertRedirect(route('admin.pricing.prices.show', $this->variant));

    $entries = SkuPriceList::query()->orderBy('id')->get();
    expect($entries)->toHaveCount(3)
        ->and($entries[0]->hpp_version_id)->toBe($this->hppVersion->id)
        ->and($entries[0]->price)->toBe(250_000)
        ->and($entries[2]->channel)->toBe(PriceChannel::Agent)
        ->and($entries[2]->agent_level_code)->toBe('silver')
        ->and($entries[2]->hpp_version_id)->toBe($this->hppVersion->id);

    // Entri price list bersifat append-only (tidak boleh diubah/dihapus).
    expect(fn () => $entries[0]->update(['price' => 1]))->toThrow(LogicException::class)
        ->and(fn () => $entries[0]->delete())->toThrow(LogicException::class);

    // Audit log mencatat semua perubahan harga (BRULE-26).
    expect(ActivityLog::query()->where('action', 'pricing.price_published')->count())->toBe(3);

    // Halaman admin index dan show merender Inertia dengan harga efektif yang benar.
    $this->actingAs($this->owner)
        ->get(route('admin.pricing.prices.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/pricing/prices/index')
            ->where('skus.0.retail_price', 250_000)
            ->where('skus.0.retail_from_price_list', true)
        );

    $this->actingAs($this->owner)
        ->get(route('admin.pricing.prices.show', $this->variant))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/pricing/prices/show')
            ->where('sku.effective_retail_price', 250_000)
            ->where('sku.hpp_version_id', $this->hppVersion->id)
            ->has('history', 3)
        );
});

it('AC-10.4 mengganti PriceQuote dan hanya menerapkan harga agen untuk agen berstatus active', function () {
    $today = now()->setTimezone('Asia/Jakarta')->format('Y-m-d');

    $this->actingAs($this->owner)->post(route('admin.pricing.prices.store', $this->variant), [
        'channel' => PriceChannel::Retail->value,
        'price' => 250_000,
        'effective_from' => $today,
    ]);

    $this->actingAs($this->owner)->post(route('admin.pricing.prices.store', $this->variant), [
        'channel' => PriceChannel::Agent->value,
        'agent_level_code' => 'silver',
        'price' => 180_000,
        'effective_from' => $today,
    ]);

    $priceQuote = app(PriceQuote::class);
    $agentQuote = app(AgentPriceQuote::class);
    $lines = [['sku_id' => $this->variant->id, 'quantity' => 2]];
    $lineOf = fn ($quote): array => collect($quote->lines)->firstWhere('sku_id', $this->variant->id);

    // Tamu & pelanggan biasa selalu menerima harga retail resmi (250_000), bukan harga agen.
    $guestResult = $priceQuote->forCart($lines, null);
    expect($guestResult->subtotal)->toBe(500_000)
        ->and($guestResult->agentPrices)->toBeFalse()
        ->and($lineOf($guestResult)['unit_price'])->toBe(250_000)
        ->and($lineOf($guestResult)['unit_hpp'])->toBe(100_000);

    // Agen suspended tidak boleh mendapat harga agen (BRULE-11).
    $suspended = AgentProfile::factory()->active('silver', 6)->create(['status' => 'suspended']);
    $suspendedResult = $priceQuote->forCart($lines, $suspended->user_id);
    expect($suspendedResult->agentPrices)->toBeFalse()
        ->and($lineOf($suspendedResult)['unit_price'])->toBe(250_000)
        ->and($agentQuote->forViewer([$this->variant->id], $suspended->user)[$this->variant->id])->toBeNull();

    // Agen active Silver mendapat override per SKU (180_000).
    $silver = AgentProfile::factory()->active('silver', 6)->create();
    $silverResult = $priceQuote->forCart($lines, $silver->user_id);
    expect($silverResult->agentPrices)->toBeTrue()
        ->and($lineOf($silverResult)['unit_price'])->toBe(180_000)
        ->and($silverResult->subtotal)->toBe(360_000)
        ->and($agentQuote->forViewer([$this->variant->id], $silver->user)[$this->variant->id])->toBe(180_000);

    // Agen active Gold (tanpa override per SKU) memakai fallback diskon level Gold (2500 bps) dari retail resmi 250_000.
    $gold = AgentProfile::factory()->active('gold', 12)->create();
    $expectedGold = 250_000 - intdiv(250_000 * 2500 + 5_000, 10_000);
    $goldResult = $priceQuote->forCart($lines, $gold->user_id);
    expect($goldResult->agentPrices)->toBeTrue()
        ->and($lineOf($goldResult)['unit_price'])->toBe($expectedGold)
        ->and($agentQuote->forViewer([$this->variant->id], $gold->user)[$this->variant->id])->toBe($expectedGold);
});

it('AC-10.4 AC-10.5 menahan publikasi harga di bawah floor sampai owner menyetujui price_below_floor', function () {
    $today = now()->setTimezone('Asia/Jakarta')->format('Y-m-d');

    // Harga retail awal yang lolos floor: 250_000.
    $this->actingAs($this->owner)->post(route('admin.pricing.prices.store', $this->variant), [
        'channel' => PriceChannel::Retail->value,
        'price' => 250_000,
        'effective_from' => $today,
    ]);

    // Coba terbitkan harga retail 120_000 (margin 1667 bps < floor retail 3000 bps).
    $this->actingAs($this->owner)
        ->post(route('admin.pricing.prices.store', $this->variant), [
            'channel' => PriceChannel::Retail->value,
            'price' => 120_000,
            'effective_from' => $today,
            'notes' => 'Diskon cuci gudang',
        ])
        ->assertRedirect(route('admin.pricing.prices.show', $this->variant))
        ->assertSessionHas('status');

    // Harga lama (250_000) tetap berlaku sampai owner menyetujui approval.
    $priceQuote = app(PriceQuote::class);
    expect($priceQuote->forCart([['sku_id' => $this->variant->id, 'quantity' => 1]], null)->subtotal)->toBe(250_000)
        ->and(SkuPriceList::query()->count())->toBe(1);

    $approval = PriceApproval::query()->sole();
    expect($approval)
        ->status->toBe(PriceApprovalStatus::Pending)
        ->proposed_price->toBe(120_000);

    // Owner menyetujui approval -> entri price list baru otomatis diterbitkan dan berlaku.
    $this->actingAs($this->owner)
        ->post(route('admin.pricing.approvals.approve', $approval), [
            'decision_reason' => 'Disetujui untuk clearance akhir musim',
        ])
        ->assertRedirect(route('admin.pricing.simulator'));

    expect($approval->refresh()->status)->toBe(PriceApprovalStatus::Approved)
        ->and(SkuPriceList::query()->count())->toBe(2)
        ->and($priceQuote->forCart([['sku_id' => $this->variant->id, 'quantity' => 1]], null)->subtotal)->toBe(120_000);
});

it('AC-10.4 membatasi pengelolaan price list hanya untuk owner', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.pricing.prices.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.pricing.prices.show', $this->variant))->assertForbidden();
    $this->actingAs($admin)->post(route('admin.pricing.prices.store', $this->variant), [
        'channel' => PriceChannel::Retail->value,
        'price' => 250_000,
        'effective_from' => now()->setTimezone('Asia/Jakarta')->format('Y-m-d'),
    ])->assertForbidden();
});

it('rejects publishing a price when the SKU has no effective HPP', function () {
    $variantWithoutHpp = ProductVariant::factory()->create(['sku' => 'PL-NO-HPP']);

    $this->actingAs($this->owner)
        ->post(route('admin.pricing.prices.store', $variantWithoutHpp), [
            'channel' => PriceChannel::Retail->value,
            'price' => 250_000,
            'effective_from' => now()->setTimezone('Asia/Jakarta')->format('Y-m-d'),
        ])
        ->assertSessionHasErrors('price');

    expect(SkuPriceList::query()->where('product_variant_id', $variantWithoutHpp->id)->exists())->toBeFalse();
});

it('loads HPP only after the SKU row is locked for price publication', function () {
    $skuRowRead = false;
    $initialTransactionLevel = DB::transactionLevel();
    DB::listen(function (QueryExecuted $query) use (&$skuRowRead): void {
        $sql = strtolower(ltrim($query->sql));

        if (str_starts_with($sql, 'select') && str_contains($sql, 'product_variants')) {
            $skuRowRead = true;
        }
    });

    $hppVersionId = $this->hppVersion->id;
    $hppLookup = Mockery::mock(HppLookup::class);
    $hppLookup->shouldReceive('effectiveAt')
        ->once()
        ->andReturnUsing(function (array $skuIds, $at) use (&$skuRowRead, $hppVersionId, $initialTransactionLevel): array {
            expect(DB::transactionLevel())->toBeGreaterThan($initialTransactionLevel)
                ->and($skuRowRead)->toBeTrue();

            return [$skuIds[0] => [
                'hpp' => 100_000,
                'is_complete' => true,
                'hpp_version_id' => $hppVersionId,
            ]];
        });
    $this->app->instance(HppLookup::class, $hppLookup);

    $result = app(PublishSkuPrice::class)->handle(
        variant: $this->variant,
        channel: PriceChannel::Retail,
        price: 250_000,
        effectiveFrom: CarbonImmutable::now()->subDay(),
        actor: $this->owner,
    );

    expect($result->published?->hpp_version_id)->toBe($hppVersionId);
});

it('locks the SKU before calculating HPP for a standalone floor approval request', function () {
    $skuRowRead = false;
    $initialTransactionLevel = DB::transactionLevel();
    DB::listen(function (QueryExecuted $query) use (&$skuRowRead): void {
        $sql = strtolower(ltrim($query->sql));

        if (str_starts_with($sql, 'select') && str_contains($sql, 'product_variants')) {
            $skuRowRead = true;
        }
    });

    $hppVersionId = $this->hppVersion->id;
    $hppLookup = Mockery::mock(HppLookup::class);
    $hppLookup->shouldReceive('effectiveAt')
        ->once()
        ->andReturnUsing(function (array $skuIds, $at) use (&$skuRowRead, $hppVersionId, $initialTransactionLevel): array {
            expect(DB::transactionLevel())->toBeGreaterThan($initialTransactionLevel)
                ->and($skuRowRead)->toBeTrue();

            return [$skuIds[0] => [
                'hpp' => 100_000,
                'is_complete' => true,
                'hpp_version_id' => $hppVersionId,
            ]];
        });
    $this->app->instance(HppLookup::class, $hppLookup);

    $approval = app(RequestPriceBelowFloorApproval::class)->handle(
        variant: $this->variant,
        channel: PriceChannel::Retail,
        proposedPrice: 120_000,
        actor: $this->owner,
        reason: 'Harga clearance',
    );

    expect($approval->hpp_version_id)->toBe($hppVersionId);
});
