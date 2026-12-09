<?php

use App\Modules\Analytics\Jobs\ExpireReportExports;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Contracts\StockReservations;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Inventory\Domain\StockMovement;
use App\Modules\Inventory\Domain\StockMovementType;
use App\Modules\Inventory\Jobs\ReleaseExpiredReservations;
use App\Modules\Inventory\Jobs\ScanLowStock;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Order\Jobs\CloseDeliveredOrderWindowsJob;
use App\Modules\Payment\Jobs\ReconcilePayments;
use App\Support\Queue\JobExecution;
use Database\Seeders\SettingsSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// Story 18.2 — Idempotensi job, registry scheduler, transaction boundary.

it('AC-18.2 menjalankan efek sekali untuk kunci idempotensi yang sama', function () {
    $runs = 0;

    $first = JobExecution::once('test:effect:1', function () use (&$runs): void {
        $runs++;
    });
    $second = JobExecution::once('test:effect:1', function () use (&$runs): void {
        $runs++;
    });

    expect($first)->toBeTrue()
        ->and($second)->toBeFalse()
        ->and($runs)->toBe(1);
    $this->assertDatabaseCount('job_executions', 1);
});

it('AC-18.2 menolak kunci kosong atau terlalu panjang agar tidak terpotong diam-diam', function (string $key) {
    JobExecution::once($key, fn () => null);
})->with([
    'kosong' => [''],
    'terlalu panjang' => [str_repeat('k', JobExecution::MAX_KEY_LENGTH + 1)],
])->throws(InvalidArgumentException::class);

it('AC-18.6 me-rollback efek dan kunci bersama sehingga retry bisa berhasil', function () {
    $variant = ProductVariant::factory()->create();
    $balance = StockBalance::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 5, 'reserved' => 0]);

    $failing = fn () => JobExecution::once('test:rollback', function () use ($balance): void {
        StockBalance::query()->whereKey($balance->id)->lockForUpdate()->firstOrFail()
            ->forceFill(['on_hand' => 4])->save();

        throw new RuntimeException('Gagal di tengah efek.');
    });

    expect($failing)->toThrow(RuntimeException::class);
    expect($balance->refresh()->on_hand)->toBe(5);
    $this->assertDatabaseCount('job_executions', 0);

    $retried = JobExecution::once('test:rollback', function () use ($balance): void {
        StockBalance::query()->whereKey($balance->id)->lockForUpdate()->firstOrFail()
            ->forceFill(['on_hand' => 4])->save();
    });

    expect($retried)->toBeTrue()->and($balance->refresh()->on_hand)->toBe(4);
});

it('AC-18.2 AC-18.6 job expiry reservasi yang dijalankan ulang tidak melepas stok dua kali', function () {
    $this->seed(SettingsSeeder::class);
    $this->travelTo(Carbon::parse('2026-12-09 10:00:00', 'UTC'));
    $variant = ProductVariant::factory()->create();
    $balance = StockBalance::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10, 'reserved' => 0]);
    app(StockReservations::class)->reserveForPaymentMethod(9101, [$variant->id => 2], PaymentMethod::Online);
    $this->travel(1)->days();

    dispatch_sync(new ReleaseExpiredReservations);
    dispatch_sync(new ReleaseExpiredReservations);

    expect($balance->refresh()->reserved)->toBe(0)
        ->and(StockMovement::query()
            ->where('product_variant_id', $variant->id)
            ->where('type', StockMovementType::Release)
            ->count())->toBe(1);
});

it('AC-18.3 mendaftarkan semua pekerjaan terjadwal PBI-06/09/12/14 tanpa tumpang tindih', function (string $job) {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event): bool => ($event->description ?? '') === $job);

    expect($event)->not->toBeNull()
        ->and($event->withoutOverlapping)->toBeTrue()
        ->and($event->onOneServer)->toBeTrue();
})->with([
    'expiry reservation' => [ReleaseExpiredReservations::class],
    'scan low stock' => [ScanLowStock::class],
    'penutupan return window' => [CloseDeliveredOrderWindowsJob::class],
    'rekonsiliasi payment' => [ReconcilePayments::class],
    'expiry export' => [ExpireReportExports::class],
]);

it('AC-18.3 handler terjadwal milik story lanjutan dapat dijalankan tanpa efek', function (string $job) {
    $before = DB::table('job_executions')->count();

    dispatch_sync(new $job);

    expect(DB::table('job_executions')->count())->toBe($before);
})->with([
    'scan low stock (Story 9.3)' => [ScanLowStock::class],
    'rekonsiliasi (Story 6.5)' => [ReconcilePayments::class],
]);
