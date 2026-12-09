<?php

use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// Story 15.4 — security baseline dan backup (AC-15.4, AC-15.5, AC-15.6; SEC-01..14, NFR-02, NFR-06).

beforeEach(function () {
    Route::middleware('web')->get('/_test/baseline', fn () => 'ok');
});

it('AC-15.4 setiap respons membawa header keamanan dan correlation id tanpa HSTS di luar production', function () {
    $response = $this->get('/_test/baseline')->assertOk();

    $response->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
        ->assertHeaderMissing('Strict-Transport-Security');
    expect($response->headers->get('X-Request-Id'))->toMatch('/^[0-9a-f-]{36}$/');

    // ID dari klien hanya dipakai bila formatnya aman untuk log.
    $echoed = $this->withHeader('X-Request-Id', 'bukan<id>valid')->get('/_test/baseline')->headers->get('X-Request-Id');
    expect($echoed)->toMatch('/^[0-9a-f-]{36}$/');
});

it('AC-15.5 production memaksa HSTS lewat HTTPS dan cookie sesi secure', function () {
    $this->app['env'] = 'production';

    $this->get('https://localhost/_test/baseline')
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');

    // Nilai default config dievaluasi ulang seolah APP_ENV=production.
    $previous = $_SERVER['APP_ENV'] ?? null;
    $_SERVER['APP_ENV'] = 'production';
    try {
        $session = require config_path('session.php');
    } finally {
        if ($previous === null) {
            unset($_SERVER['APP_ENV']);
        } else {
            $_SERVER['APP_ENV'] = $previous;
        }
    }

    expect($session['secure'])->toBeTrue()
        ->and(config('session.http_only'))->toBeTrue()
        ->and(config('session.same_site'))->toBe('lax');
});

it('AC-15.5 password memakai hash adaptif dan web group memakai proteksi CSRF', function () {
    $user = User::factory()->create(['password' => 'rahasia-kuat-123']);

    expect(Hash::info($user->password)['algoName'])->toBe('bcrypt')
        ->and($user->password)->not->toContain('rahasia-kuat-123')
        ->and(app(Kernel::class)->getMiddlewareGroups()['web'])->toContain(PreventRequestForgery::class);
});

it('AC-15.6 backup database terenkripsi dan dapat direstore', function () {
    Storage::fake('backups');
    config(['backup.key' => 'base64:'.base64_encode(random_bytes(32))]);
    $users = User::factory()->count(3)->create();

    $this->artisan('backup:run')->assertSuccessful();

    $files = Storage::disk('backups')->files();
    expect($files)->toHaveCount(1);
    $encrypted = Storage::disk('backups')->get($files[0]);
    expect($encrypted)->not->toContain($users->first()->email)
        ->and($encrypted)->not->toContain('SQLite format');

    $target = tempnam(sys_get_temp_dir(), 'restore');
    unlink($target);
    try {
        $this->artisan('backup:restore', ['file' => $files[0], '--to' => $target])->assertSuccessful();

        $restored = new PDO('sqlite:'.$target);
        expect((int) $restored->query('select count(*) from users')->fetchColumn())->toBe(User::query()->count());
    } finally {
        $restored = null;
        @unlink($target);
    }
});

it('AC-15.6 backup gagal keras tanpa kunci enkripsi dan menghapus arsip lewat retensi', function () {
    Storage::fake('backups');

    config(['backup.key' => null]);
    $this->artisan('backup:run')->assertFailed();
    expect(Storage::disk('backups')->files())->toBe([]);

    config(['backup.key' => 'base64:'.base64_encode(random_bytes(32))]);
    Storage::disk('backups')->put('db-old.sqlite.enc', 'x');
    touch(Storage::disk('backups')->path('db-old.sqlite.enc'), now()->subDays(config('backup.retention_days') + 1)->getTimestamp());

    $this->artisan('backup:run')->assertSuccessful();
    expect(Storage::disk('backups')->exists('db-old.sqlite.enc'))->toBeFalse()
        ->and(Storage::disk('backups')->files())->toHaveCount(1);
});

it('AC-15.6 backup dijadwalkan harian (RPO 24 jam)', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains((string) $event->command, 'backup:run'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 1 * * *')
        ->and($event->timezone)->toBe('Asia/Jakarta');
});
