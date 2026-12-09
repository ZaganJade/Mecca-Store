<?php

use App\Models\User;
use App\Modules\Analytics\Jobs\BuildReportExport;
use App\Modules\Inventory\Jobs\RecomputeStockOpnameVariance;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Payment\Jobs\ProcessPaymentEvent;
use App\Modules\Shipping\Domain\Shipment;
use App\Modules\Shipping\Domain\ShipmentStatus;
use App\Modules\Shipping\Jobs\PollShipmentTracking;
use App\Support\ProviderException;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->withoutVite());

function queueFailureShipment(string $awb): Shipment
{
    $order = Order::factory()->create([
        'payment_method' => PaymentMethod::Online,
        'status' => OrderStatus::Shipped,
    ]);

    return Shipment::query()->create([
        'order_id' => $order->id,
        'courier' => 'jne',
        'service' => 'REG',
        'status' => ShipmentStatus::PickedUp,
        'awb' => $awb,
        'idempotency_key' => 'queue-failure-fixture-'.$order->id,
    ]);
}

it('AC-18.1 AC-18.4 AC-18.5 retries database jobs with the mock provider and exposes only safe terminal failure metadata', function () {
    Http::preventStrayRequests();
    Mail::fake();

    $bad = queueFailureShipment('PRIVATE-AWB-ERR');
    $good = queueFailureShipment('MOCK-QUEUE-SUCCESS');
    PollShipmentTracking::dispatch($bad->id)->onConnection('database')->onQueue('tracking-test');
    PollShipmentTracking::dispatch($good->id)->onConnection('database')->onQueue('tracking-test');
    $queued = DB::table('jobs')->where('queue', 'tracking-test')->oldest('id')->first();
    $uuid = json_decode($queued->payload, true, flags: JSON_THROW_ON_ERROR)['uuid'];
    $work = fn () => $this->artisan('queue:work', [
        'connection' => 'database',
        '--queue' => 'tracking-test',
        '--once' => true,
        '--sleep' => 0,
        '--tries' => 1,
    ])->assertSuccessful();

    $work();
    $this->assertDatabaseCount('failed_jobs', 0);
    $released = DB::table('jobs')->where('queue', 'tracking-test')->where('attempts', 1)->sole();
    expect($released->available_at)->toBeGreaterThan(now()->getTimestamp());
    $work();
    expect($good->refresh()->status)->toBe(ShipmentStatus::Delivered);

    $this->travel(61)->seconds();
    $work();
    $this->assertDatabaseCount('failed_jobs', 0);
    $this->travel(61)->seconds();
    $work();
    $this->travelBack();

    $this->assertDatabaseHas('failed_jobs', ['uuid' => $uuid, 'queue' => 'tracking-test']);
    $this->assertDatabaseMissing('jobs', ['queue' => 'tracking-test']);
    expect($bad->refresh()->status)->toBe(ShipmentStatus::PickedUp);

    $this->actingAs(User::factory()->owner()->create())
        ->get('/admin/job-failures')
        ->assertOk()
        ->assertDontSee('PRIVATE-AWB-ERR')
        ->assertDontSee('Simulasi layanan tracking provider sedang tidak tersedia.')
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/administration/job-failures')
            ->has('failures.data', 1)
            ->has('failures.data.0', fn (Assert $failure) => $failure
                ->where('correlation_id', $uuid)
                ->where('job_name', PollShipmentTracking::class)
                ->where('queue', 'tracking-test')
                ->where('object_type', 'shipment')
                ->where('object_id', (string) $bad->id)
                ->where('attempts', 3)
                ->where('error_type', ProviderException::class)
                ->has('failed_at')));
});

it('allows only a verified owner to view the failed job log', function () {
    $this->get('/admin/job-failures')->assertRedirect(route('login'));
    $this->actingAs(User::factory()->admin()->create())->get('/admin/job-failures')->assertForbidden();
    $this->actingAs(User::factory()->create())->get('/admin/job-failures')->assertForbidden();
    $this->actingAs(User::factory()->owner()->unverified()->create())->get('/admin/job-failures')
        ->assertRedirect(route('verification.notice'));
    $this->actingAs(User::factory()->owner()->create())->get('/admin/job-failures')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/administration/job-failures')
            ->has('failures.data', 0));
});

it('attaches only an internal object reference to object-bound jobs', function (object $command, array $reference) {
    Queue::connection('database')->push($command, '', 'metadata-test');

    $payload = json_decode(DB::table('jobs')->sole()->payload, true, flags: JSON_THROW_ON_ERROR);

    expect($payload['mecca_failure_reference'] ?? null)->toBe($reference);
})->with([
    'payment' => [new ProcessPaymentEvent(42), ['type' => 'payment_event', 'id' => 42]],
    'stock opname' => [new RecomputeStockOpnameVariance(43), ['type' => 'stock_opname', 'id' => 43]],
    'report export' => [new BuildReportExport(44), ['type' => 'report_export', 'id' => 44]],
]);

it('records a queued job without object metadata once per correlation ID', function () {
    $queue = Queue::connection('database');
    $queue->push(new PollShipmentTracking, '', 'metadata-test');
    $job = $queue->pop('metadata-test');
    $event = new JobFailed('database', $job, new RuntimeException('PRIVATE-FIXTURE-DETAIL'));

    event($event);
    event($event);

    $failure = DB::table('queue_job_failures')->sole();
    expect($failure->correlation_id)->toBe($job->uuid())
        ->and($failure->object_type)->toBeNull()
        ->and($failure->object_id)->toBeNull()
        ->and($failure->error_type)->toBe(RuntimeException::class);
});

it('lets other failure listeners continue if the metadata table is unavailable', function (bool $warningFails) {
    $queue = Queue::connection('database');
    $queue->push(new PollShipmentTracking, '', 'metadata-test');
    $job = $queue->pop('metadata-test');
    Schema::drop('queue_job_failures');

    if ($warningFails) {
        Log::shouldReceive('warning')
            ->once()
            ->with('Metadata kegagalan job tidak tersimpan.', Mockery::type('array'))
            ->andThrow(new RuntimeException('Synthetic log writer failure'));
    }

    $recorded = false;
    app('events')->listen(JobFailed::class, static function () use (&$recorded): void {
        $recorded = true;
    });

    event(new JobFailed('database', $job, new RuntimeException('PRIVATE-FIXTURE-DETAIL')));

    expect($recorded)->toBeTrue();
})->with([
    'warning emitted' => [false],
    'log handler fails' => [true],
]);
