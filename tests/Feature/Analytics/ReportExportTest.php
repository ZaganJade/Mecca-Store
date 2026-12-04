<?php

use App\Models\User;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Analytics\Contracts\KpiReadModel;
use App\Modules\Analytics\Domain\KpiPeriod;
use App\Modules\Analytics\Domain\KpiSnapshot;
use App\Modules\Analytics\Domain\ReportExport;
use App\Modules\Analytics\Domain\ReportExportStatus;
use App\Modules\Analytics\Jobs\BuildReportExport;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

// Story 14.4 — Ekspor Laporan CSV (AC-14.5, FR-041, ARC-03, AKS-11)

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
});

it('AC-14.5 admin meminta ekspor dan job menghasilkan CSV', function () {
    Storage::fake('private');
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.analytics.exports.store'), [
            'from' => '2026-12-01',
            'to' => '2026-12-04',
            'confirm_pii' => true,
        ])
        ->assertRedirect(route('admin.analytics.exports.index'));

    $export = ReportExport::query()->sole();

    expect($export->status)->toBe(ReportExportStatus::Completed)
        ->and($export->path)->not->toBeNull()
        ->and($export->rows)->toBeGreaterThan(0);

    Storage::disk('private')->assertExists($export->path);

    $csv = Storage::disk('private')->get($export->path);

    expect($csv)->toContain('Bagian')
        ->and($csv)->toContain('revenue');
});

it('AC-14.5 ekspor PII wajib konfirmasi', function () {
    Storage::fake('private');
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.analytics.exports.store'), [
            'from' => '2026-12-01',
            'to' => '2026-12-04',
        ])
        ->assertSessionHasErrors('confirm_pii');

    expect(ReportExport::query()->count())->toBe(0);
});

it('AC-14.5 permintaan ekspor tercatat di activity log', function () {
    Storage::fake('private');
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.analytics.exports.store'), [
            'from' => '2026-12-01',
            'to' => '2026-12-02',
            'confirm_pii' => true,
        ]);

    $log = DB::table('activity_logs')
        ->where('action', 'report.export_requested')
        ->where('object_type', 'report_export')
        ->first();

    expect($log)->not->toBeNull();
});

it('AC-14.5 menolak rentang tanggal tidak valid', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.analytics.exports.store'), [
            'from' => '2026-12-05',
            'to' => '2026-12-01',
            'confirm_pii' => true,
        ])
        ->assertSessionHasErrors('to');
});

it('AC-14.5 berkas dapat diunduh lewat signed URL', function () {
    Storage::fake('private');
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.analytics.exports.store'), [
            'from' => '2026-12-01',
            'to' => '2026-12-04',
            'confirm_pii' => true,
        ]);

    $export = ReportExport::query()->sole();
    $url = URL::temporarySignedRoute(
        'admin.analytics.exports.download',
        now()->addMinutes(10),
        ['export' => $export->id],
    );

    $this->actingAs($admin)
        ->get($url)
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');
});

it('AC-14.5 unduhan tanpa tanda tangan ditolak', function () {
    Storage::fake('private');
    $admin = User::factory()->admin()->create();
    $export = ReportExport::query()->create([
        'report' => 'kpi',
        'status' => ReportExportStatus::Completed,
        'period_from' => '2026-12-01',
        'period_to' => '2026-12-04',
        'path' => 'reports/kpi-test.csv',
        'requested_by' => $admin->id,
        'expires_at' => now()->addHour(),
    ]);

    Storage::disk('private')->put('reports/kpi-test.csv', "a,b\n1,2\n");

    $this->actingAs($admin)
        ->get(route('admin.analytics.exports.download', $export))
        ->assertForbidden();
});

it('AC-14.5 ekspor kedaluwarsa tidak bisa diunduh', function () {
    Storage::fake('private');
    $admin = User::factory()->admin()->create();
    $export = ReportExport::query()->create([
        'report' => 'kpi',
        'status' => ReportExportStatus::Completed,
        'period_from' => '2026-12-01',
        'period_to' => '2026-12-04',
        'path' => 'reports/kpi-old.csv',
        'requested_by' => $admin->id,
        'expires_at' => now()->subHour(),
    ]);

    Storage::disk('private')->put('reports/kpi-old.csv', "a,b\n1,2\n");

    expect($export->isDownloadable())->toBeFalse();

    $url = URL::temporarySignedRoute(
        'admin.analytics.exports.download',
        now()->addMinutes(10),
        ['export' => $export->id],
    );

    $this->actingAs($admin)->get($url)->assertStatus(410);
});

it('AC-14.5 halaman ekspor menampilkan daftar milik sendiri', function () {
    Storage::fake('private');
    $admin = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.analytics.exports.store'), [
            'from' => '2026-12-01',
            'to' => '2026-12-02',
            'confirm_pii' => true,
        ]);

    ReportExport::query()->create([
        'report' => 'kpi',
        'status' => ReportExportStatus::Completed,
        'period_from' => '2026-11-01',
        'period_to' => '2026-11-02',
        'requested_by' => $other->id,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.analytics.exports.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/analytics/exports')
            ->has('exports', 1)
            ->where('exports.0.status', 'completed')
            ->whereNot('exports.0.period_from', '2026-11-01')
        );
});

it('AC-14.5 pelanggan tidak bisa meminta ekspor', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('admin.analytics.exports.store'), [
            'from' => '2026-12-01',
            'to' => '2026-12-02',
            'confirm_pii' => true,
        ])
        ->assertForbidden();
});

it('AC-14.5 job menandai gagal bila pembuatan berkas error', function () {
    Storage::fake('private');
    $admin = User::factory()->admin()->create();

    $export = ReportExport::query()->create([
        'report' => 'kpi',
        'status' => ReportExportStatus::Queued,
        'period_from' => '2026-12-01',
        'period_to' => '2026-12-02',
        'requested_by' => $admin->id,
    ]);

    // KpiReadModel gagal membaca data → job harus menandai ekspor gagal,
    // bukan meninggalkan status queued tanpa jejak.
    $failingKpis = new class implements KpiReadModel
    {
        public function summary(KpiPeriod $period): KpiSnapshot
        {
            throw new RuntimeException('Sumber data tidak tersedia');
        }
    };

    expect(fn () => (new BuildReportExport($export->id))->handle(
        $failingKpis,
        app(Settings::class),
    ))->toThrow(RuntimeException::class);

    expect($export->refresh()->status)->toBe(ReportExportStatus::Failed)
        ->and($export->failure_reason)->toBe('Sumber data tidak tersedia');
});

it('AC-14.5 ekspor periode sama tidak menimpa berkas pemohon lain', function () {
    Storage::fake('private');
    $first = User::factory()->admin()->create();
    $second = User::factory()->admin()->create();

    foreach ([$first, $second] as $user) {
        $this->actingAs($user)->post(route('admin.analytics.exports.store'), [
            'from' => '2026-12-01',
            'to' => '2026-12-04',
            'confirm_pii' => true,
        ])->assertRedirect();
    }

    $exports = ReportExport::query()->orderBy('id')->get();

    expect($exports)->toHaveCount(2)
        ->and($exports[0]->path)->not->toBe($exports[1]->path);

    Storage::disk('private')->assertExists($exports[0]->path);
    Storage::disk('private')->assertExists($exports[1]->path);
});

it('AC-14.5 signed URL pemohon tidak memberikan akses kepada admin lain', function () {
    Storage::fake('private');
    $owner = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();

    $this->actingAs($owner)->post(route('admin.analytics.exports.store'), [
        'from' => '2026-12-01',
        'to' => '2026-12-04',
        'confirm_pii' => true,
    ])->assertRedirect();

    $export = ReportExport::query()->sole();
    $url = URL::temporarySignedRoute(
        'admin.analytics.exports.download',
        now()->addMinutes(10),
        ['export' => $export->id],
    );

    $this->actingAs($other)->get($url)->assertForbidden();
    $this->actingAs($owner)->get($url)->assertOk();
});

it('AC-14.5 formula dalam data katalog tidak dieksekusi saat CSV dibuka', function () {
    Storage::fake('private');
    $admin = User::factory()->admin()->create();
    $export = ReportExport::query()->create([
        'report' => 'kpi',
        'status' => ReportExportStatus::Queued,
        'period_from' => '2026-12-01',
        'period_to' => '2026-12-04',
        'requested_by' => $admin->id,
    ]);

    $kpis = new class implements KpiReadModel
    {
        public function summary(KpiPeriod $period): KpiSnapshot
        {
            return new KpiSnapshot(
                revenue: 0,
                shippingRevenue: 0,
                orderCount: 0,
                averageOrderValue: 0,
                hppTotal: 0,
                contributionProfit: 0,
                profitComplete: true,
                lowStockSkus: 0,
                outOfStockSkus: 0,
                returns: null,
                topProducts: [['sku' => 'SKU1', 'product_name' => '=HYPERLINK("bad")', 'quantity' => 1, 'revenue' => 0]],
                campaignSources: [],
            );
        }
    };

    (new BuildReportExport($export->id))->handle($kpis, app(Settings::class));

    $csv = Storage::disk('private')->get($export->refresh()->path);
    expect($csv)->toContain("'=HYPERLINK");
});
