<?php

use App\Models\User;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Order\Actions\CloseDeliveredOrderWindows;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Return\Contracts\EvidenceScanner;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnEvidence;
use App\Modules\Return\Domain\ReturnStatus;
use App\Modules\Return\Infrastructure\EvidenceLinks;
use App\Support\ProviderException;
use Carbon\CarbonImmutable;
use Database\Seeders\SettingsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ReturnFixtures;

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
    $this->withoutVite();
    Storage::fake('private');
    $this->customer = User::factory()->create();
    $this->actingAs($this->customer);
});

it('AC-12.1 shows only eligible quantities from the owned delivered order', function () {
    $order = ReturnFixtures::delivered($this->customer);
    $this->get(route('returns.create', $order->order_number))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('storefront/return/create')->where('order.order_number', $order->order_number)
        ->where('order.items.0.eligible_quantity', 2)->missing('order.items.0.unit_hpp'));
    $other = ReturnFixtures::delivered(User::factory()->create());
    $this->get(route('returns.create', $other->order_number))->assertNotFound();
});

it('AC-12.1 and AC-12.2 submit a real return with private re-encoded evidence audit and history', function () {
    $order = ReturnFixtures::delivered($this->customer);
    $this->post(route('returns.store', $order->order_number), [
        ...ReturnFixtures::submission($order), 'photos' => [UploadedFile::fake()->image('private-name.jpg')],
        'inspection_result' => 'resellable', 'restock_decision' => 'restocked',
    ])->assertRedirect();
    $case = ReturnCase::query()->sole();
    expect($case->status)->toBe(ReturnStatus::Submitted)->and($case->inspection_result)->toBeNull();
    $photo = $case->evidence()->sole();
    Storage::disk('private')->assertExists($photo->path);
    expect($photo->path)->not->toContain('private-name')->and($photo->mime_type)->toBe('image/png');
    $this->assertDatabaseHas('return_status_histories', ['return_id' => $case->id, 'transition' => 'T-R01']);
    $this->assertDatabaseHas('activity_logs', ['action' => 'return.submitted', 'object_id' => (string) $case->id]);
    $this->assertDatabaseCount('return_inspections', 0);
    $this->get(route('returns.show', $case))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('storefront/return/show')->where('return_case.status', 'submitted')
        ->where('return_case.history.0.status_label', 'Diajukan')
        ->has('return_case.evidence', 1)->missing('return_case.evidence.0.path'));
});

it('AC-12.2 rejects missing fake oversized or excessive photos using Settings limits', function () {
    $order = ReturnFixtures::delivered($this->customer);
    $data = ReturnFixtures::submission($order);
    $this->post(route('returns.store', $order->order_number), $data)->assertSessionHasErrors('photos');
    $this->post(route('returns.store', $order->order_number), [...$data, 'photos' => [UploadedFile::fake()->createWithContent('fake.jpg', '<?php echo 1;')]])
        ->assertSessionHasErrors('photos');
    $settings = app(Settings::class);
    $this->post(route('returns.store', $order->order_number), [...$data, 'photos' => [UploadedFile::fake()->image('large.jpg')->size($settings->get('upload.max_mb') * 1024 + 1)]])
        ->assertSessionHasErrors('photos.0');
    $this->post(route('returns.store', $order->order_number), [...$data, 'photos' => array_map(
        fn () => UploadedFile::fake()->image('fixture.jpg'), range(0, $settings->get('upload.max_files'))
    )])->assertSessionHasErrors('photos');
    $this->assertDatabaseCount('returns', 0);
    expect(Storage::disk('private')->allFiles())->toBe([]);
});

it('AC-12.1 prevents cumulative over-return and cleans files after a failed submission', function () {
    $order = ReturnFixtures::delivered($this->customer);
    $photo = fn () => UploadedFile::fake()->image('fixture.png');
    $this->post(route('returns.store', $order->order_number), [...ReturnFixtures::submission($order, 2), 'photos' => [$photo()]])->assertRedirect();
    $this->post(route('returns.store', $order->order_number), [...ReturnFixtures::submission($order, 1), 'photos' => [$photo()]])
        ->assertSessionHasErrors('items.'.$order->items()->sole()->id);
    $this->assertDatabaseCount('returns', 1);
    expect(Storage::disk('private')->allFiles())->toHaveCount(1);
    $other = ReturnFixtures::delivered($this->customer);
    $this->post(route('returns.store', $other->order_number), [...ReturnFixtures::submission($order), 'photos' => [$photo()]])
        ->assertSessionHasErrors('items.'.$order->items()->sole()->id);
});

it('SEC-08 requires both a live signed URL and ownership for evidence', function () {
    $order = ReturnFixtures::delivered($this->customer);
    $this->post(route('returns.store', $order->order_number), [...ReturnFixtures::submission($order), 'photos' => [UploadedFile::fake()->image('fixture.jpg')]]);
    $case = ReturnCase::query()->sole();
    $url = app(EvidenceLinks::class)->temporary($case->evidence()->sole());
    $this->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
    $this->get(route('returns.show', $case))->assertNotFound();
    $this->actingAs($this->customer);
    $this->get(route('returns.evidence', $case->evidence()->sole()))->assertForbidden();
    parse_str(parse_url($url, PHP_URL_QUERY), $query);
    $this->travelTo(CarbonImmutable::createFromTimestamp($query['expires'] + 1));
    $this->get($url)->assertForbidden();
});

it('SEC-08 fails closed if the scanner is unavailable and never treats the mock as production antivirus', function () {
    $order = ReturnFixtures::delivered($this->customer);
    config(['services.evidence_scanner.driver' => 'unconfigured']);
    $this->post(route('returns.store', $order->order_number), [...ReturnFixtures::submission($order), 'photos' => [UploadedFile::fake()->image('fixture.jpg')]])
        ->assertSessionHasErrors('photos');
    $this->assertDatabaseCount('returns', 0);
    config(['services.evidence_scanner.driver' => 'mock']);
    $original = app()->environment();
    app()->instance('env', 'production');
    try {
        expect(fn () => app(EvidenceScanner::class)->assertClean('unused'))->toThrow(ProviderException::class);
        expect(app(EvidenceLinks::class)->temporary(
            new ReturnEvidence
        ))->toBeNull();
    } finally {
        app()->instance('env', $original);
    }
});

it('SEC-08 rejects the deterministic malware scenario before storing any evidence', function () {
    $order = ReturnFixtures::delivered($this->customer);
    $image = UploadedFile::fake()->image('fixture.png');
    $contents = file_get_contents($image->getPathname()).'EICAR-STANDARD-ANTIVIRUS-TEST-FILE';
    $this->post(route('returns.store', $order->order_number), [
        ...ReturnFixtures::submission($order), 'photos' => [UploadedFile::fake()->createWithContent('fixture.png', $contents)],
    ])->assertSessionHasErrors('photos');
    expect(Storage::disk('private')->allFiles())->toBe([]);
    $this->assertDatabaseCount('returns', 0);
});

it('AC-12.8 rejects submissions immediately after the window and closes delivered orders idempotently by job action', function () {
    $days = app(Settings::class)->get('return.window_days');
    $order = ReturnFixtures::delivered($this->customer, 1, CarbonImmutable::now()->subDays($days + 1));
    $this->post(route('returns.store', $order->order_number), [...ReturnFixtures::submission($order), 'photos' => [UploadedFile::fake()->image('fixture.jpg')]])
        ->assertSessionHasErrors('order');
    $close = app(CloseDeliveredOrderWindows::class);
    expect($close->handle())->toBe(1)->and($order->refresh()->status)->toBe(OrderStatus::Completed)
        ->and($close->handle())->toBe(0);
});

it('AC-12.8 never completes an order while a non-final return exists', function () {
    $days = app(Settings::class)->get('return.window_days');
    $order = ReturnFixtures::delivered($this->customer, 1, CarbonImmutable::now()->subDays($days + 1));
    ReturnCase::factory()->create(['order_id' => $order->id, 'customer_id' => $this->customer->id]);
    expect(app(CloseDeliveredOrderWindows::class)->handle())->toBe(0)->and($order->refresh()->status)->toBe(OrderStatus::Delivered);
});
