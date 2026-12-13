<?php

use Database\Seeders\SettingsSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;

// SEC-05 di belakang reverse proxy: kuota guest dihitung per IP klien asli
// hanya bila proxy terdaftar di TRUSTED_PROXIES; tanpa itu header
// X-Forwarded-For diabaikan sehingga tidak bisa dipalsukan untuk lolos limit.

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
    $this->withoutVite();
    Http::preventStrayRequests();
});

function catalogSearchLimit(): int
{
    return RateLimiter::limiter('catalog-search')(Request::create('/'))->maxAttempts;
}

function searchViaProxy(string $clientIp): TestResponse
{
    return test()->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
        ->get('/catalog?q=dress', ['X-Forwarded-For' => $clientIp]);
}

it('SEC-05 memakai IP klien dari proxy tepercaya sehingga tamu tidak berbagi kuota', function () {
    config(['trustedproxy.proxies' => '10.0.0.1']);

    foreach (range(1, catalogSearchLimit()) as $attempt) {
        searchViaProxy('203.0.113.1')->assertOk();
    }

    searchViaProxy('203.0.113.1')->assertTooManyRequests();
    searchViaProxy('203.0.113.2')->assertOk();
});

it('SEC-05 mengabaikan X-Forwarded-For bila proxy tidak dipercaya', function () {
    config(['trustedproxy.proxies' => null]);

    foreach (range(1, catalogSearchLimit()) as $attempt) {
        searchViaProxy('203.0.113.1')->assertOk();
    }

    // Header palsu tidak membuka kuota baru: kuncinya tetap REMOTE_ADDR.
    searchViaProxy('203.0.113.99')->assertTooManyRequests();
});
