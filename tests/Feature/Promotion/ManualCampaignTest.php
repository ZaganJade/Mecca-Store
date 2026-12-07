<?php

use App\Models\User;
use App\Modules\Promotion\Actions\CreateManualCampaign;
use App\Modules\Promotion\Contracts\SocialPublicationRequest;
use App\Modules\Promotion\Contracts\SocialPublicationResult;
use App\Modules\Promotion\Contracts\SocialPublisherPort;
use App\Modules\Promotion\Domain\Campaign;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function manualCampaignData(): array
{
    return [
        'name' => 'Koleksi maroon', 'source' => 'instagram', 'medium' => 'social',
        'destination_path' => '/', 'caption' => 'Fixture promosi', 'idempotency_key' => (string) Str::uuid(),
    ];
}

it('AC-16.1 provides a deterministic manual mock without any outbound request', function () {
    Http::preventStrayRequests();
    $request = new SocialPublicationRequest('instagram', 'Fixture', [], 'https://shop.example.test/?utm_source=instagram', (string) Str::uuid());
    $port = app(SocialPublisherPort::class);
    expect($port->publish($request)->mode)->toBe('manual')
        ->and($port->publish($request)->postRef)->toBeNull();
    Http::assertNothingSent();
});

it('AC-16.3 disables API publishing with an explanation and no secrets in props', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.campaigns.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/promotion/campaigns')
            ->where('api_enabled', false)->where('api_disabled_reason', fn (string $value) => str_contains($value, 'manual'))
            ->missing('credentials')->missing('api_key'));
});

it('AC-16.4 creates a real UTM link and audit record and returns success', function () {
    Http::preventStrayRequests();
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->post(route('admin.campaigns.store'), manualCampaignData())
        ->assertRedirect(route('admin.campaigns.index'))->assertSessionHas('status');
    $campaign = Campaign::query()->sole();
    $this->assertDatabaseHas('activity_logs', ['action' => 'campaign.manual_link_created', 'object_id' => (string) $campaign->id]);

    $url = parse_url($campaign->link());
    $this->get(($url['path'] ?? '/').'?'.$url['query'])->assertOk()
        ->assertSessionHas('promotion.attribution.source', 'instagram')
        ->assertSessionHas('promotion.attribution.campaign', $campaign->code);
    Http::assertNothingSent();
});

it('AC-16.4 enforces permission at route and service, even for staff without the permission', function () {
    $admin = User::factory()->admin()->create();
    Gate::define('publish-campaign', fn (User $user): bool => false);
    $this->actingAs($admin)->post(route('admin.campaigns.store'), manualCampaignData())->assertForbidden();
    expect(fn () => app(CreateManualCampaign::class)->handle($admin, manualCampaignData()))
        ->toThrow(AuthorizationException::class);
    expect(Campaign::query()->count())->toBe(0);
});

it('denies customers agents and guests access to manual publication', function () {
    foreach ([User::factory()->create(), User::factory()->agent()->create()] as $user) {
        $this->actingAs($user)->get(route('admin.campaigns.index'))->assertForbidden();
        $this->post(route('admin.campaigns.store'), manualCampaignData())->assertForbidden();
    }
    auth()->forgetGuards();
    $this->get(route('admin.campaigns.index'))->assertRedirect(route('login'));
});

it('rejects external redirects script identifiers and invalid form data', function () {
    $this->actingAs(User::factory()->admin()->create());
    $this->post(route('admin.campaigns.store'), [...manualCampaignData(), 'destination_path' => '//evil.example'])
        ->assertSessionHasErrors('destination_path');
    $this->post(route('admin.campaigns.store'), [...manualCampaignData(), 'source' => '<script>'])
        ->assertSessionHasErrors('source');
    $this->post(route('admin.campaigns.store'), [])->assertSessionHasErrors(['name', 'idempotency_key']);
    expect(Campaign::query()->count())->toBe(0);
});

it('deduplicates retried publication requests', function () {
    $this->actingAs(User::factory()->admin()->create());
    $data = manualCampaignData();
    $this->post(route('admin.campaigns.store'), $data)->assertRedirect();
    $this->post(route('admin.campaigns.store'), $data)->assertRedirect();
    expect(Campaign::query()->count())->toBe(1);
});

it('keeps the campaign when its creator is deleted', function () {
    $admin = User::factory()->admin()->create();
    $campaign = app(CreateManualCampaign::class)->handle($admin, manualCampaignData());

    $admin->delete();

    expect($campaign->fresh()->created_by)->toBeNull();
});

it('returns the campaign saved by a competing request with the same key', function () {
    $admin = User::factory()->admin()->create();
    $data = manualCampaignData();
    $published = null;
    $publisher = Mockery::mock(SocialPublisherPort::class);
    $publisher->shouldReceive('publish')->once()->andReturnUsing(function () use ($admin, $data, &$published) {
        $published = Campaign::factory()->create([
            ...$data, 'created_by' => $admin->id,
        ]);

        return new SocialPublicationResult(postRef: null, mode: 'manual');
    });
    app()->instance(SocialPublisherPort::class, $publisher);

    $returned = app(CreateManualCampaign::class)->handle($admin, $data);

    expect($returned->id)->toBe($published->id);
    $this->assertDatabaseCount('campaigns', 1);
});
