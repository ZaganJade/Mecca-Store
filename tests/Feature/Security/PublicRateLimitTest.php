<?php

use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\CheckoutFixtures;

// SEC-05 — rate limit endpoint publik: pencarian, voucher, checkout. Login memakai lockout SEC-01 sendiri.

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
    $this->withoutVite();
    Http::preventStrayRequests();
});

/** Batas dibaca dari limiter bernama: angkanya keputusan kebijakan, bukan literal test. */
function publicRateLimit(string $name): int
{
    $limiter = RateLimiter::limiter($name);
    expect($limiter)->not->toBeNull();

    return $limiter(Request::create('/'))->maxAttempts;
}

it('SEC-05 pencarian katalog ditolak 429 setelah batas guest per IP terlampaui', function () {
    $max = publicRateLimit('catalog-search');

    foreach (range(1, $max) as $attempt) {
        $this->get('/catalog?q=dress')->assertOk();
    }

    // Klien Inertia butuh status 429 + Retry-After untuk menampilkan pesan, bukan modal HTML.
    $this->get('/catalog?q=dress', ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest'])
        ->assertTooManyRequests()
        ->assertHeader('Retry-After');

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->get('/catalog?q=dress')->assertOk();
});

it('SEC-05 penerapan voucher ditolak 429 setelah batas per user terlampaui', function () {
    $max = publicRateLimit('voucher');
    [$attacker, $other] = User::factory()->count(2)->create()->all();
    $guess = fn (string $code): array => [
        'courier' => 'MOCK-REG', 'service' => 'REG', 'payment_method' => 'online', 'voucher_code' => $code,
    ];

    foreach (range(1, $max) as $attempt) {
        $this->actingAs($attacker)->post(route('checkout.shipping'), $guess('TEBAK'.$attempt))->assertRedirect();
    }

    $this->actingAs($attacker)->post(route('checkout.shipping'), $guess('TEBAK0'))
        ->assertTooManyRequests()
        ->assertHeader('Retry-After');

    // Kuota voucher terpisah dari kuota langkah checkout lain.
    $this->actingAs($attacker)->post(route('checkout.orders'))->assertRedirect();

    // Kunci per user: akun lain dari IP yang sama tidak ikut terblokir.
    $this->actingAs($other)->post(route('checkout.shipping'), $guess('TEBAK0'))->assertRedirect();
});

it('SEC-05 satu request berisi banyak kode voucher hanya membuka kode pertama yang tidak dikenal', function () {
    CheckoutFixtures::cart($this);
    $this->post(route('checkout.address'), CheckoutFixtures::address())->assertSessionHasNoErrors();

    $this->post(route('checkout.shipping'), [
        'courier' => 'MOCK-REG', 'service' => 'REG', 'payment_method' => 'online',
        'voucher_codes' => ['TEBAK1', 'TEBAK2', 'TEBAK3'],
    ])->assertSessionHasErrors('voucher_code');

    // Batas voucher dihitung per request: bila semua kode dinilai sekaligus, laju tebakan ikut berlipat.
    expect(session('errors')->first('voucher_code'))
        ->toContain('TEBAK1')
        ->not->toContain('TEBAK2')
        ->not->toContain('TEBAK3');
});

it('SEC-05 langkah checkout berbagi batas dan halaman checkout tetap terbuka', function () {
    $max = publicRateLimit('checkout');
    CheckoutFixtures::cart($this);

    foreach (range(1, $max) as $attempt) {
        $this->post(route('checkout.orders'))->assertRedirect();
    }

    $this->post(route('checkout.orders'))->assertTooManyRequests()->assertHeader('Retry-After');
    $this->post(route('checkout.address'), CheckoutFixtures::address())->assertTooManyRequests();
    $this->get(route('checkout.show'))->assertOk();
});
