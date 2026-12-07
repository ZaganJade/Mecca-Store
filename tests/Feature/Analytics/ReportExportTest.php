<?php

use App\Models\User;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Analytics\Actions\ApplyReportExportTransition;
use App\Modules\Analytics\Contracts\KpiReadModel;
use App\Modules\Analytics\Domain\KpiPeriod;
use App\Modules\Analytics\Domain\KpiSnapshot;
use App\Modules\Analytics\Domain\ReportExport;
use App\Modules\Analytics\Domain\ReportExportStatus;
use App\Modules\Analytics\Domain\ReportExportTransition;
use App\Modules\Analytics\Jobs\BuildReportExport;
use App\Modules\Analytics\Jobs\ExpireReportExports;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

// Story 14.4 — Ekspor Laporan CSV (AC-14.5, FR-041, ARC-03, AKS-11)

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
});

function exportKpis(int $hpp = 0, int $profit = 0): KpiReadModel
{
    return new class($hpp, $profit) implements KpiReadModel
    {
        public function __construct(private int $hpp, private int $profit) {}

        public function summary(KpiPeriod $period): KpiSnapshot
        {
            return new KpiSnapshot(
                revenue: 100_000, shippingRevenue: 10_000, orderCount: 1, averageOrderValue: 100_000,
                hppTotal: $this->hpp, contributionProfit: $this->profit, profitComplete: true,
                lowStockSkus: 0, outOfStockSkus: 0, returns: null,
                topProducts: [], campaignSources: [],
            );
        }
    };
}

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

it('AC-14.5 menutup masa berlaku ekspor menjadi expired dan menghapus berkas tanpa menyentuh job lain', function () {
    Storage::fake('private');
    $admin = User::factory()->admin()->create();
    $completed = ReportExport::query()->create([
        'report' => 'kpi', 'status' => ReportExportStatus::Completed,
        'period_from' => '2026-12-01', 'period_to' => '2026-12-04',
        'path' => 'reports/expired.csv', 'requested_by' => $admin->id,
        'expires_at' => now()->subMinute(),
    ]);
    Storage::disk('private')->put('reports/expired.csv', "a,b\n1,2\n");
    $queued = ReportExport::query()->create([
        'report' => 'kpi', 'status' => ReportExportStatus::Queued,
        'period_from' => '2026-12-01', 'period_to' => '2026-12-04', 'requested_by' => $admin->id,
    ]);
    $failed = ReportExport::query()->create([
        'report' => 'kpi', 'status' => ReportExportStatus::Failed,
        'period_from' => '2026-12-01', 'period_to' => '2026-12-04', 'requested_by' => $admin->id,
    ]);

    app(ExpireReportExports::class)->handle(app(ApplyReportExportTransition::class));
    app(ExpireReportExports::class)->handle(app(ApplyReportExportTransition::class));

    expect($completed->refresh()->status)->toBe(ReportExportStatus::Expired)
        ->and($queued->refresh()->status)->toBe(ReportExportStatus::Queued)
        ->and($failed->refresh()->status)->toBe(ReportExportStatus::Failed);
    Storage::disk('private')->assertMissing('reports/expired.csv');
});

it('AC-14.5 unduhan setelah kedaluwarsa mencatat status expired dan menolak akses', function () {
    Storage::fake('private');
    $admin = User::factory()->admin()->create();
    $export = ReportExport::query()->create([
        'report' => 'kpi', 'status' => ReportExportStatus::Completed,
        'period_from' => '2026-12-01', 'period_to' => '2026-12-04',
        'path' => 'reports/late.csv', 'requested_by' => $admin->id,
        'expires_at' => now()->subMinute(),
    ]);
    Storage::disk('private')->put('reports/late.csv', "a,b\n1,2\n");
    $url = URL::temporarySignedRoute('admin.analytics.exports.download', now()->addMinutes(10), ['export' => $export->id]);

    $this->actingAs($admin)->get($url)->assertStatus(410);
    expect($export->refresh()->status)->toBe(ReportExportStatus::Expired);
    Storage::disk('private')->assertMissing('reports/late.csv');
});

it('AC-14.5 HPP dan profit tidak bocor ke ekspor admin non-owner', function () {
    Storage::fake('private');
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();

    foreach ([[$admin, false], [$owner, true]] as [$user, $includeProfit]) {
        $export = ReportExport::query()->create([
            'report' => 'kpi', 'status' => ReportExportStatus::Queued,
            'period_from' => '2026-12-01', 'period_to' => '2026-12-04', 'requested_by' => $user->id,
        ]);
        (new BuildReportExport($export->id))->handle(exportKpis(55_000, 35_000), app(Settings::class));
        $csv = Storage::disk('private')->get($export->refresh()->path);

        if ($includeProfit) {
            expect($csv)->toContain('hpp_total')->toContain('contribution_profit');
        } else {
            expect($csv)->not->toContain('hpp_total')->not->toContain('contribution_profit')->not->toContain('55000');
        }
    }
});

it('AC-14.5 mengisi ulang periode setelah permintaan ekspor', function () {
    Storage::fake('private');
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.analytics.exports.store'), [
        'from' => '2026-12-01', 'to' => '2026-12-04', 'confirm_pii' => true,
    ])->assertSessionHasNoErrors();

    $this->actingAs($admin)->get(route('admin.analytics.exports.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/analytics/exports')
            ->where('period.from', '2026-12-01')->where('period.to', '2026-12-04'));
});

it('AC-14.5 ekspor completed tanpa masa berlaku tidak dapat diunduh', function () {
    $export = ReportExport::query()->create([
        'report' => 'kpi', 'status' => ReportExportStatus::Completed,
        'period_from' => '2026-12-01', 'period_to' => '2026-12-04',
        'path' => 'reports/legacy.csv', 'requested_by' => User::factory()->admin()->create()->id,
    ]);

    expect($export->isDownloadable())->toBeFalse();
});

it('AC-14.5 menolak transisi status export yang tidak ada di FSD', function () {
    $transitions = app(ApplyReportExportTransition::class);
    $export = ReportExport::query()->create([
        'report' => 'kpi', 'status' => ReportExportStatus::Queued,
        'period_from' => '2026-12-01', 'period_to' => '2026-12-04',
    ]);

    expect(fn () => $transitions->handle($export->id, ReportExportTransition::Expire))
        ->toThrow(ValidationException::class);
    expect($export->refresh()->status)->toBe(ReportExportStatus::Queued);
});
it('AC-14.5 retries a redelivered export stuck in running', function () {
    Storage::fake('private');
    $admin = User::factory()->admin()->create();
    $export = ReportExport::query()->create([
        'report' => 'kpi', 'status' => ReportExportStatus::Running,
        'period_from' => '2026-12-01', 'period_to' => '2026-12-04',
        'requested_by' => $admin->id,
    ]);

    (new BuildReportExport($export->id))->handle(exportKpis(), app(Settings::class));

    expect($export->refresh()->status)->toBe(ReportExportStatus::Completed);
    Storage::disk('private')->assertExists($export->path);
});

it('AC-14.5 rejects a start status transition from running', function () {
    $export = ReportExport::query()->create([
        'report' => 'kpi', 'status' => ReportExportStatus::Running,
        'period_from' => '2026-12-01', 'period_to' => '2026-12-04',
    ]);

    expect(fn () => app(ApplyReportExportTransition::class)->handle($export->id, ReportExportTransition::Start))
        ->toThrow(ValidationException::class);
});

it('AC-14.5 persists the FSD running status for an active export', function () {
    $export = ReportExport::query()->create([
        'report' => 'kpi', 'status' => ReportExportStatus::Queued,
        'period_from' => '2026-12-01', 'period_to' => '2026-12-04',
    ]);

    $started = app(ApplyReportExportTransition::class)->handle($export->id, ReportExportTransition::Start);

    expect($started?->status->value)->toBe('running');
});

it('AC-14.5 migrates legacy processing exports to the FSD running status', function () {
    $admin = User::factory()->admin()->create();
    $exportId = DB::table('report_exports')->insertGetId([
        'report' => 'kpi', 'status' => 'processing',
        'period_from' => '2026-12-01', 'period_to' => '2026-12-04',
        'requested_by' => $admin->id, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $migrations = glob(database_path('migrations/*report_export_running_status.php'));
    expect($migrations)->not->toBeEmpty();

    $migration = require $migrations[0];
    $migration->up();

    expect(DB::table('report_exports')->where('id', $exportId)->value('status'))->toBe('running');
});
