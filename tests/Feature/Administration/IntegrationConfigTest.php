<?php

use App\Models\User;
use App\Modules\Administration\Domain\ActivityLog;
use App\Modules\Administration\Domain\IntegrationConfig;
use Inertia\Testing\AssertableInertia as Assert;

// DAT-37 / SEC-07 — secret hanya di environment; UI menampilkan hint termask dan rotasi.

it('lists integrations without exposing secret values', function () {
    config(['payment.mock_webhook_secret' => 'whsec_test_value_abcd1234']);
    $owner = User::factory()->owner()->create();

    $response = $this->withoutVite()->actingAs($owner)->get(route('admin.integrations.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/administration/integrations')
        ->where('integrations.0.provider', 'payment')
        ->where('integrations.0.secret_configured', true)
        ->where('integrations.0.secret_ref', 'PAYMENT_MOCK_WEBHOOK_SECRET')
    );
    expect($response->getContent())->not->toContain('whsec_test_value_abcd1234');
});

it('records a rotation with a masked hint and an activity log', function () {
    config(['payment.mock_webhook_secret' => 'whsec_test_value_abcd1234']);
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->post(route('admin.integrations.rotate', 'payment'))
        ->assertSessionHasNoErrors();

    $record = IntegrationConfig::query()->sole();
    expect($record->secret_hint)->toBe('••••1234')
        ->and($record->secret_ref)->toBe('PAYMENT_MOCK_WEBHOOK_SECRET')
        ->and($record->rotated_at)->not->toBeNull();

    $log = ActivityLog::query()->sole();
    expect($log->action)->toBe('integration.secret_rotated')
        ->and(json_encode($log->after_state))->not->toContain('whsec_test_value');
});

it('refuses to record a rotation when the secret is missing', function () {
    config(['services.social_publisher.token' => null]);

    $this->actingAs(User::factory()->owner()->create())
        ->post(route('admin.integrations.rotate', 'social'))
        ->assertSessionHasErrors('integration_social');

    expect(IntegrationConfig::query()->count())->toBe(0);
});

it('is owner only', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.integrations.index'))
        ->assertForbidden();
});
