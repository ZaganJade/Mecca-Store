<?php

use App\Models\User;
use App\Modules\Promotion\Contracts\SocialPublicationRequest;
use App\Modules\Promotion\Contracts\SocialPublicationResult;
use App\Modules\Promotion\Contracts\SocialPublisherPort;
use App\Modules\Promotion\Domain\Campaign;
use App\Modules\Promotion\Jobs\PublishCampaign;
use App\Support\ProviderException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

// Story 16.2 — publikasi asinkron dan riwayat (AC-16.2, AC-16.5, AC-16.6).

beforeEach(function () {
    $this->withoutVite();
    Http::preventStrayRequests();
});

/** @return array<string, string> */
function publicationCampaignData(): array
{
    return [
        'name' => 'Koleksi lebaran', 'source' => 'instagram', 'medium' => 'social',
        'destination_path' => '/', 'caption' => 'Fixture promosi', 'idempotency_key' => (string) Str::uuid(),
    ];
}

/** Port palsu: mengembalikan hasil atau melempar error, dan mencatat panggilan. */
function fakePublisher(SocialPublicationResult|ProviderException $outcome): object
{
    $fake = new class($outcome) implements SocialPublisherPort
    {
        /** @var list<SocialPublicationRequest> */
        public array $calls = [];

        public function __construct(private SocialPublicationResult|ProviderException $outcome) {}

        public function publish(SocialPublicationRequest $request): SocialPublicationResult
        {
            $this->calls[] = $request;

            return $this->outcome instanceof ProviderException ? throw $this->outcome : $this->outcome;
        }
    };
    app()->instance(SocialPublisherPort::class, $fake);

    return $fake;
}

it('AC-16.6 tanpa kredensial owner tidak ada publikasi API, hanya tautan manual', function () {
    Queue::fake();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.campaigns.store'), publicationCampaignData())
        ->assertRedirect();

    Queue::assertNotPushed(PublishCampaign::class);
    expect(Campaign::query()->sole()->mode)->toBe('manual');
    $this->assertDatabaseCount('campaign_publications', 0);
});

it('AC-16.2 dengan kredensial, publikasi diantrekan tanpa memanggil provider di request', function () {
    config(['services.social_publisher.token' => 'token-uji']);
    Queue::fake();
    $publisher = fakePublisher(new SocialPublicationResult(postRef: 'ig-1', mode: 'auto'));

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.campaigns.store'), publicationCampaignData())
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $campaign = Campaign::query()->sole();
    expect($publisher->calls)->toBe([]);
    $this->assertDatabaseHas('campaign_publications', ['campaign_id' => $campaign->id, 'status' => 'queued', 'channel' => 'instagram']);
    Queue::assertPushed(PublishCampaign::class, 1);
});

it('AC-16.5 hasil publikasi sukses tersimpan dan terlihat admin', function () {
    config(['services.social_publisher.token' => 'token-uji']);
    $publisher = fakePublisher(new SocialPublicationResult(postRef: 'ig-123', mode: 'auto'));
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.campaigns.store'), publicationCampaignData())->assertRedirect();

    $campaign = Campaign::query()->sole();
    expect($publisher->calls)->toHaveCount(1)
        ->and($publisher->calls[0]->campaignUrl)->toBe($campaign->link())
        ->and($campaign->mode)->toBe('auto')
        ->and($campaign->post_ref)->toBe('ig-123');

    $this->actingAs($admin)
        ->get(route('admin.campaigns.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/promotion/campaigns')
            ->where('api_enabled', true)
            ->where('campaigns.data.0.publications.0.status', 'published')
            ->where('campaigns.data.0.publications.0.post_ref', 'ig-123'));
});

it('AC-16.2 kegagalan publikasi tercatat tanpa menggagalkan pembuatan campaign', function () {
    config(['services.social_publisher.token' => 'token-uji']);
    fakePublisher(new ProviderException('policy_rejected', retryable: false));

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.campaigns.store'), publicationCampaignData())
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $campaign = Campaign::query()->sole();
    $this->assertDatabaseHas('campaign_publications', [
        'campaign_id' => $campaign->id,
        'status' => 'failed',
        'error_code' => 'policy_rejected',
    ]);
    expect($campaign->link())->toContain('utm_source=instagram');
});

it('AC-16.2 error sementara dicoba ulang lalu gagal setelah batas percobaan', function () {
    config(['services.social_publisher.token' => 'token-uji']);
    Queue::fake();
    $this->actingAs(User::factory()->admin()->create())->post(route('admin.campaigns.store'), publicationCampaignData());
    $publicationId = (int) Campaign::query()->sole()->publications()->value('id');
    fakePublisher(new ProviderException('timeout', retryable: true));

    $job = (new PublishCampaign($publicationId))->withFakeQueueInteractions();
    $job->handle(app(SocialPublisherPort::class));
    $job->assertReleased();
    $this->assertDatabaseHas('campaign_publications', ['id' => $publicationId, 'status' => 'queued', 'attempts' => 1]);

    $job->failed(new ProviderException('timeout', retryable: true));
    $this->assertDatabaseHas('campaign_publications', ['id' => $publicationId, 'status' => 'failed', 'error_code' => 'timeout']);
});
